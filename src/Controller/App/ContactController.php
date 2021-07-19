<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\DBAL\ConnectionException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\Persistence\Mapping\MappingException;
use libphonenumber\PhoneNumberFormat;
use LogicException;
use ReflectionException;
use Src\Classes\AbstractController;
use Src\Classes\FIOAnalyzerHelper;
use Src\Classes\Functions;
use Src\Classes\Helper;
use Src\Classes\PredisClient;
use Src\DBAL\LogActionType;
use Src\DBAL\RoleUseType;
use Src\DTO\ContactRepositoryFindContactsParams;
use Src\Entity\Contact;
use Src\Entity\ContactEmail;
use Src\Entity\ContactHistory;
use Src\Entity\ContactPhone;
use Src\Entity\ContactTag;
use Src\Entity\Project;
use Src\Entity\Task;
use Src\Entity\User;
use Src\Entity\UserGroup;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ConflictException;
use Src\Exception\Http\ForbiddenException;
use Src\Exception\Http\NotFoundException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Repository\ContactPhoneRepository;
use Src\Repository\ContactRepository;
use Src\Repository\ContactTagRepository;
use Src\Repository\ProjectRepository;
use Src\Repository\UserRepository;
use Src\Security\Voter\ContactVoter;
use Src\Service\LibPhoneNumber;
use Src\Service\TimeZoneByPhone;
use Src\Validator\PropertyValidator\Constraints\ContactScheme;
use Src\Validator\PropertyValidator\Constraints\ContactTransferScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class ContactController
 *
 * @package Src\Controller\App
 * @Route("/contacts")
 */
class ContactController extends AbstractController
{
    /**
     * @Route(
     *     methods={"GET"}
     * )
     * @param Request             $request
     * @param ContactRepository   $contactRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getContacts(
        Request                $request,
        ContactRepository      $contactRepository,
        NormalizerInterface    $normalizer
    ): JsonResponse
    {
        $currentUser = $this->getUser();
        $params = new ContactRepositoryFindContactsParams();

        /* Модификация параметров */

        // Влияем на responsible_id, project_id и group_id
        if ($currentUser->getRole()->getUse() === RoleUseType::FOR_ADMINISTRATION) {
            $responsible_id = $request->get("responsible_id", 0);
            $project_id = $request->get("project_id", 0);
            $group_id = $request->get("group_id", 0);

            // Если есть грант на просмотр контактов за группой
            if ($this->isGranted(ContactVoter::VIEW_OUTSIDE_GROUP)) {
                if ($group_id > 0) {
                    $params->group_ids[] = $group_id;
                }
            } else {
                if ($this->getUser()->getGroup() instanceof UserGroup) {
                    $params->group_ids[] = $this->getUser()->getGroup()->getId();
                } else {
                    return $this->json([
                        "meta" => [
                            "type" => "array",
                            "count" => 0
                        ],
                        "data" => []
                    ]);
                }
            }

        } else if ($currentUser->getRole()->getUse() === RoleUseType::FOR_CALLS) {
            $responsible_id = $currentUser->getId(); // Только мои контакты
            $project_id = $currentUser->getProject()->getId(); // Оператор должен видеть контакты текущего проекта
        } else {
            throw new LogicException(sprintf("Не удаётся обработать тип роли, доступные варианты [%s]", join(", ", RoleUseType::toArray())));
        }

        $findContactOptions = [];

        if ($request->query->has("last_call_at")) {
            $findContactOptions["last_call_at"] = boolval($request->get("last_call_at")); // yes или no
        }

        if ($responsible_id) {
            $params->users_ids[] = $responsible_id;
        }

        if ($project_id) {
            $params->project_ids[] = $project_id;
        }

        if ($request->query->has("q")) {
            // Поиск только по номеру
            if (preg_match("/^(\+7|8)[0-9 -]+/m", $request->get("q"))) {
                $contactPhoneQuery = $contactRepository->findByPhoneNumber($request->get("q"));
                return $this->json([
                    "meta" => [
                        "type" => "array",
                        "count" => $contactPhoneQuery->count()
                    ],
                    "data" => $normalizer->normalize($contactPhoneQuery->getQuery()->getResult())
                ]);
            }

            $params->q = (string)$request->get("q");
        }

        if ($request->query->has("task")) {
            $params->task = $request->get("task");
        }

        if ($request->query->has("sort_by")) {
            foreach ((array)$request->get("sort_by", []) as $orderBy => $value) {
                switch ($orderBy) {
                    case "contact":
                    {
                        $params->sort_by["c.last_name"] = strtoupper($value);
                        $params->sort_by["c.first_name"] = strtoupper($value);
                        break;
                    }
                    case "responsible":
                    {
                        $params->sort_by["owner.last_name"] = strtoupper($value);
                        $params->sort_by["owner.first_name"] = strtoupper($value);
                        break;
                    }
                    case "project":
                    {
                        $params->sort_by["project.name"] = strtoupper($value);
                        break;
                    }
                    case "last_call_at":
                    {
                        $params->sort_by["c.last_call_at"] = strtoupper($value);
                        break;
                    }
                }
            }
        }

        if ($request->query->has("call_up")) {
            $params->call_up = (boolean)$request->get("call_up", null);
        }

        if ($request->query->has("last_call_at")) {
            $params->last_call_at = $request->get("last_call_at", null);
        }

        if ($request->query->has("contact_created_at")) {
            $params->created_at = Helper::unixtimeToDatePeriod($request->get("contact_created_at"));
        }

        if ($request->query->has("tag_ids")) {
            $params->tag_ids = Functions::explode(",", $request->get("tag_ids"), PHP_INT_MAX, ["trim", "intval"]);
        }

        // Статусы
        if ($request->query->has("status_ids")) {
            $params->status_ids = Functions::explode(",", $request->get("status_ids"), PHP_INT_MAX, ["trim", "intval"]);
        }

        $params->offset = (int)$request->get("offset", 0);
        $params->count = (int)$request->get("count", 50);

        $contacts = $contactRepository->findContacts($params);


        // Дополнительные поля в Response
        $fields = Functions::explode(",", $request->get("fields", ""), PHP_INT_MAX, 'trim');
        $contactsNormalized = $normalizer->normalize($contacts->getQuery()->getResult(), null, [
            ...$fields
        ]);

        // Механизм кэширования подсчёта количества.

        if ($request->query->has("offset")) {
            $request->query->remove("offset");
        }
        $countKey = md5(json_encode($request->query->all()) . $this->getUser()->getId());
        if (!PredisClient::getInstance()->exists($countKey)) {
            PredisClient::getInstance()->set($countKey, $contacts->count(), 'EX', 120);
        }

        $contactCount = (integer)PredisClient::getInstance()->get($countKey);

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $contactCount
            ],
            "data" => $contactsNormalized
        ]);
    }

    /**
     * @Route(
     *     methods={"POST"}
     * )
     * @param Request                $request
     * @param EntityManagerInterface $manager
     * @param LibPhoneNumber         $libPhoneNumber
     * @param PropertyValidator      $propertyValidator
     * @param ContactTagRepository   $contactTagRepository
     *
     * @return Response
     * @throws BadRequestException
     * @throws UnprocessableEntity
     */
    public function postContacts(
        Request $request,
        EntityManagerInterface $manager,
        LibPhoneNumber $libPhoneNumber,
        PropertyValidator $propertyValidator,
        ContactTagRepository $contactTagRepository
    ): Response
    {
        // Проверяю входящие данные
        $propertyValidator->validate($request->request->all(), ContactScheme::class);

        $fio = "{$request->get("last_name")} {$request->get("first_name")} {$request->get("middle_name")}";
        $fioNormal = (new FIOAnalyzerHelper())->fioNormalizer($fio);

        $contact = new Contact();
        $contact->setFirstName($fioNormal["first_name"]);
        $contact->setLastName($fioNormal["last_name"]);
        $contact->setMiddleName($fioNormal["middle_name"]);
        $contact->setNotes($request->get("notes"));
        $contact->setCity($request->get("city"));
        $contact->setRegion($request->get("region"));
        $contact->setAddress($request->get("address"));

        $contact->setOwner($this->getUser());
        $contact->setOrganization($this->getUser()->getOrganization());

        if ($this->getUser()->getRole()->getUse() === RoleUseType::FOR_CALLS) {
            // Когда оператор создаёт контакт, что мало вероятно
            // Он создаёт контакт в текущем проекте.
            $contact->setProject($this->getUser()->getProject());
        } else {
            // Все остальные (администраторы) без проекта
            $contact->setProject(null); // Новый контакт без проекта
        }

        // Emails
        $emails = $request->get("emails", []);
        foreach ($emails as $item) {

            $contactEmail = new ContactEmail();
            $contactEmail->setValue($item["value"]);
            $contactEmail->setLabel($item["label"]);
            $contactEmail->setContact($contact);

            $manager->persist($contactEmail);
        }

        // Phones
        $phones = $request->get("phones", []);
        $country_code = "RU";
        foreach ($phones as $item) {
            $number = $libPhoneNumber->parsePhoneNumber($item["value"], $country_code); // TODO: Region code optional

            $contactPhone = new ContactPhone();
            $contactPhone->setRaw($libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::E164));
            $contactPhone->setCountryCode($country_code);
            $contactPhone->setCountryCallingCode($number->getCountryCode());
            $contactPhone->setInternational($libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::INTERNATIONAL));
            $contactPhone->setLabel(empty(!$item["label"]) ? $item["label"] : null);
            $contactPhone->setContact($contact);

            $manager->persist($contactPhone);
        }

        // Tags
        $tags = $request->get("tags", []);
        foreach ($tags as $item) {
            if (!isset($item["id"]) || $item["id"] <= 0) {

                // Проверка на уникальность. UNIQ в entity не добавить т.к. в разных
                // организациях могут быть одинаковые имена.
                if ($contactTagRepository->findOneBy(["name" => $item["name"]])) {
                    throw new UnprocessableEntity("Tag \"{$item["name"]}\" not unique", "tag_not_unique");
                }

                // Создания новых тегов
                $tags = new ContactTag();
                $tags->setName($item["name"]);
                $tags->setColor($item["color"]);
                $tags->setOrganization($this->getUser()->getOrganization());
                $manager->persist($tags);
                $contact->addTags($tags);
            } else {
                // Привязка существующих тегов
                $tags = $contactTagRepository->find($item["id"]);
                if ($tags) {
                    if ($tags instanceof ContactTag) {
                        $manager->persist($tags);
                        $contact->addTags($tags);
                    }
                }
            }
        }

        $manager->persist($contact);
        $manager->flush();

        $this->logInfo(LogActionType::CONTACT_POSTCONTACTS, [
            "id" => $contact->getId()
        ]);

        return $this->json([
            "id" => $contact->getId()
        ], Response::HTTP_CREATED);
    }


    /**
     * @Route(
     *     path="/{contact_id}",
     *     methods={"PATCH"}
     * )
     * @param int                    $contact_id
     * @param Request                $request
     * @param EntityManagerInterface $manager
     * @param ContactRepository      $contactRepository
     * @param LibPhoneNumber         $libPhoneNumber
     * @param PropertyValidator      $propertyValidator
     * @param ContactTagRepository   $contactTagRepository
     *
     * @return Response
     * @throws BadRequestException
     * @throws UnprocessableEntity
     * @throws ConflictException|ConnectionException
     */
    public function patchContacts(
        int $contact_id,
        Request $request,
        EntityManagerInterface $manager,
        ContactRepository $contactRepository,
        LibPhoneNumber $libPhoneNumber,
        PropertyValidator $propertyValidator,
        ContactTagRepository $contactTagRepository
    ): Response
    {
        $propertyValidator->validate($request->request->all(), ContactScheme::class);

        // start transaction
        $manager->getConnection()->beginTransaction();

        try {
            $contact = $contactRepository->find($contact_id);

            $contact->setFirstName($request->get("first_name", $contact->getFirstName()));
            $contact->setLastName($request->get("last_name", $contact->getLastName()));
            $contact->setMiddleName($request->get("middle_name", $contact->getMiddleName()));
            $contact->setNotes($request->get("notes", $contact->getNotes()));
            $contact->setCity($request->get("city", $contact->getCity()));
            $contact->setRegion($request->get("region", $contact->getRegion()));
            $contact->setAddress($request->get("address", $contact->getRegion()));

            // Emails
            $emails = $request->get("emails", []);

            if (count($emails) > 0) {
                foreach ($contact->getEmails() as $value) {
                    $manager->remove($value);
                }
                $manager->flush();
            }

            foreach ($emails as $item) {

                $contactEmail = new ContactEmail();
                $contactEmail->setValue($item["value"]);
                $contactEmail->setLabel($item["label"]);
                $contactEmail->setContact($contact);

                $manager->persist($contactEmail);
            }

            // Phones
            $phones = $request->get("phones", []);
            if (count($phones) > 0) {
                foreach ($contact->getPhones() as $value) {
                    $manager->remove($value);
                }
                $contact->setDefaultPhone(null);
                $manager->flush();
            }

            $country_code = "RU"; // TODO: Region code optional
            foreach ($phones as $item) {
                $number = $libPhoneNumber->parsePhoneNumber($item["value"], $country_code);

                $contactPhone = new ContactPhone();
                $contactPhone->setRaw($libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::E164));
                $contactPhone->setCountryCode($country_code);
                $contactPhone->setCountryCallingCode($number->getCountryCode());
                $contactPhone->setInternational($libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::INTERNATIONAL));
                $contactPhone->setLabel(empty(!$item["label"]) ? $item["label"] : null);
                $contactPhone->setContact($contact);

                $manager->persist($contactPhone);
            }

            // Tags
            $tags = $request->get("tags", []);

            if (count($tags) > 0) {
                $isRemovedTag = false;
                foreach ($contact->getTags() as $value) {
                    $contact->removeTags($value);
                    $isRemovedTag = true;
                }
                if ($isRemovedTag) {
                    $manager->flush();
                }
            } else {
                $contact->getTags()->clear();
            }

            foreach ($tags as $item) {
                if (!isset($item["id"]) || $item["id"] <= 0) {

                    // Проверка на уникальность. UNIQ в entity не добавить т.к. в разных
                    // организациях могут быть одинаковые имена.
                    if ($contactTagRepository->findOneBy(["name" => $item["name"]])) {
                        throw new UnprocessableEntity("Tag \"{$item["name"]}\" not unique", "tag_not_unique");
                    }

                    // При обновлении контакта могут быть созданы новые контакты
                    $tags = new ContactTag();
                    $tags->setName($item["name"]);
                    $tags->setColor($item["color"]);
                    $tags->setOrganization($this->getUser()->getOrganization());
                    $manager->persist($tags);
                    $contact->addTags($tags);
                } else {
                    // Привязка существующих тегов
                    $tags = $contactTagRepository->find($item["id"]);
                    if ($tags) {
                        if ($tags instanceof ContactTag) {
                            $tags->setColor($item["color"]);
                            $manager->persist($tags);
                            $contact->addTags($tags);
                        }
                    }
                }
            }

            $manager->persist($contact);
            $manager->flush();
            $manager->getConnection()->commit();

            $this->logInfo(LogActionType::CONTACT_PATCHCONTACTS, [
                "id" => $contact_id
            ]);

        } catch (ConnectionException $e) {
            $manager->getConnection()->rollBack();
            throw new ConflictException("Contact update error", "update_contacts_error");
        }

        return new Response("", Response::HTTP_NO_CONTENT);
    }


    /**
     * @Route(
     *     path="/{contact_id}/phone/{phone_number_id}/default",
     *     requirements={"contact_id": "\d+", "phone_number_id": "\d+"},
     *     methods={"PATCH"}
     * )
     * @param int                    $contact_id
     * @param int                    $phone_number_id
     * @param Request                $request
     * @param ContactRepository      $contactRepository
     * @param ContactPhoneRepository $contactPhoneRepository
     * @param EntityManagerInterface $manager
     * @param TranslatorInterface    $translator
     *
     * @return Response
     * @throws NotFoundException
     */
    public function setDefaultPhoneNumber(
        int $contact_id,
        int $phone_number_id,
        Request $request,
        ContactRepository $contactRepository,
        ContactPhoneRepository $contactPhoneRepository,
        EntityManagerInterface $manager,
        TranslatorInterface $translator
    ): Response
    {
        $contact = $contactRepository->find($contact_id);

        if (!$contact instanceof Contact) {
            throw new NotFoundException($translator->trans("Contact not found.", [], null, $request->getLocale()), "contact_not_found");
        }

        $contactPhone = $contactPhoneRepository->find($phone_number_id);

        if (!$contactPhone instanceof ContactPhone) {
            throw new NotFoundException($translator->trans("The phone number was not found.", [], null, $request->getLocale()), "phone_number_not_found");
        }

        $contact->setDefaultPhone($contactPhone);

        $manager->flush();

        $this->logInfo(LogActionType::CONTACT_SETDEFAULTPHONENUMBER, [
            "contact_id" => $contact_id,
            "phone_number_id" => $phone_number_id
        ]);

        return new Response("", Response::HTTP_NO_CONTENT);
    }


    /**
     * @Route(
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                 $id
     * @param ContactRepository   $contactRepository
     * @param NormalizerInterface $normalizer
     *
     * @param TimeZoneByPhone     $timeZoneByPhone
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getById(
        int $id,
        ContactRepository $contactRepository,
        NormalizerInterface $normalizer,
        TimeZoneByPhone $timeZoneByPhone
    ): JsonResponse
    {
        $contact = $contactRepository->find($id);

        if (!$contact instanceof Contact) {
            throw new NotFoundException("Contact not found", "contact_not_found");
        }

        $this->denyAccessUnlessGranted(ContactVoter::VIEW, $contact, "Этот контакт вам не принадлежит!");

        $contactsNormalized = $normalizer->normalize($contact, "json", [
            "phones",
            "emails",
            "last_status",
            "tags",
            "responsible",
            "project" => [
                "statuses"
            ]
        ]);

        // Вычисление временной зоны контакта по номеру телефона.
        if (key_exists("phones", $contactsNormalized)) {
            $phones = $contactsNormalized["phones"];
            if ($phones instanceof ArrayCollection) {
                if ($phones->count() > 0) {
                    $phone = $phones->first();
                    if (key_exists("raw", $phone)) {
                        $contactsNormalized["tz"] = $timeZoneByPhone->getTimeZoneByPhone($phone["raw"]);
                    }
                }
            }
        }

        return $this->json($contactsNormalized);
    }


    /**
     * @Route(
     *     path="/{number}",
     *     requirements={"number":
     *     "^(8|\+\d{1,3})(\d{10}|\s([0-9]{1,3})\s(\d{3}-\d{2}-\d{2})|(|\s+)\((\d+)\)(|\s)([0-9]{7}|\s(\d{3})\s(\d{4})))"},
     *     methods={"GET"}
     * )
     * @param string              $number
     * @param ContactRepository   $contactRepository
     * @param NormalizerInterface $normalizer
     * @param LibPhoneNumber      $libPhoneNumber
     *
     * @return JsonResponse
     * @throws BadRequestException
     * @throws ExceptionInterface
     * @throws NotFoundException
     * @throws NonUniqueResultException
     */
    public function getByPhoneNumber(
        string $number,
        ContactRepository $contactRepository,
        NormalizerInterface $normalizer,
        LibPhoneNumber $libPhoneNumber
    ): JsonResponse
    {
        if (!$libPhoneNumber->validate($number)) {
            throw new BadRequestException('The phone number is incorrect', 'invalid_phone_number');
        }
        $phoneNumber = $libPhoneNumber->parsePhoneNumber($number);
        $phoneUtils = $libPhoneNumber->getPhoneUtil();

        $contact = $contactRepository->findByPhoneNumber(
            $phoneUtils->format($phoneNumber, PhoneNumberFormat::E164)
        );

        if (!$contact instanceof Contact) {
            throw new NotFoundException("Contact not found", "contact_not_found");
        }

        $contactsNormalized = $normalizer->normalize($contact, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "firstName",
                "lastName",
                "middleName",
                "city",
                "region",
                "notes",
                "defaultPhone" => ["id", "raw", "international", "label", "countryCode", "countryCallingCode"],
                "phones" => ["id", "raw", "international", "label", "countryCode", "countryCallingCode"],
                "emails" => ["id", "value", "type"],
                "user" => ["id", "firstName", "lastName", "middleName"]
            ],

            AbstractNormalizer::CALLBACKS => [
                "value" => function ($inner, $outer) use ($libPhoneNumber) {

                    if ($outer instanceof ContactPhone) {
                        $phoneNumber = $libPhoneNumber->parsePhoneNumber($inner);
                        return $libPhoneNumber->getPhoneUtil()->format($phoneNumber, PhoneNumberFormat::E164);
                    }

                    return $inner;
                }
            ]
        ]);

        $this->logInfo(LogActionType::CONTACT_GETBYPHONENUMBER, [
            "number" => $number
        ]);

        return $this->json($contactsNormalized);
    }


    /**
     * @Route(
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"DELETE"}
     * )
     * @param int                    $id
     * @param ContactRepository      $contactRepository
     * @param EntityManagerInterface $manager
     *
     * @return Response
     * @throws NotFoundException
     * @throws UnprocessableEntity
     */
    public function delete(
        int $id,
        ContactRepository $contactRepository,
        EntityManagerInterface $manager
    )
    {
        $this->denyAccessUnlessGranted(ContactVoter::DELETE, Contact::class);

        $contact = $contactRepository->find($id);

        if (!$contact instanceof Contact) {
            throw new NotFoundException("Contact not found", "contact_not_found");
        }

        $contact->setDeletedAt(new DateTime());

        $manager->persist($contact);
        $manager->flush();

        $this->logInfo(LogActionType::CONTACT_DELETE, [
            "id" => $id
        ]);

        return new Response("", Response::HTTP_NO_CONTENT);
    }


    /**
     * Выполнить передачу контактов по заданным параметрам.
     *
     * @Route(
     *     path="/transfer",
     *     methods={"POST"}
     * )
     *
     * @param Request                $request
     * @param ProjectRepository      $projectRepository
     * @param UserRepository         $userRepository
     * @param ContactRepository      $contactRepository
     * @param PropertyValidator      $propertyValidator
     * @param EntityManagerInterface $manager
     *
     * @return Response
     * @throws BadRequestException
     * @throws ConflictException
     * @throws ForbiddenException
     * @throws UnprocessableEntity
     * @throws MappingException
     * @throws ReflectionException
     */
    public function transfer(
        Request $request,
        ProjectRepository $projectRepository,
        UserRepository $userRepository,
        ContactRepository $contactRepository,
        PropertyValidator $propertyValidator,
        EntityManagerInterface $manager
    ): Response
    {
        set_time_limit(300);

        $propertyValidator->validate($request->request->all(), ContactTransferScheme::class);

        $target_users = new ArrayCollection($userRepository->findBy(["id" => $request->get("target_users")]));

        if ($target_users->count() == 0) {
            throw new ConflictException("The target users are not available.", "users_unavailable");
        }


        if (count((array)$request->get("target_contacts", [])) > 0) {
            // Если передали не пустой массив
            $target_contacts = new ArrayCollection($contactRepository->findBy([
                "id" => (array)$request->get("target_contacts", [])
            ]));
        } else {
            // Если передали пустой массив
            $params = new ContactRepositoryFindContactsParams();
            $params->count_amount = false; // Говорим, что нам не нужно считать количество возвращаемых элементов.
            $params->count = 10000; // Физически не более 10 000 тыс. TODO: Могут быть проблемы, так как фактически будет создано 10000 тыс объектов.

            $filters = $request->get("filters", []);

            // Если нет параметров, запрещаем передачу.
            if (empty($filters)) {
                throw new ForbiddenException("It is forbidden to perform this operation without installed filters.");
            }

            if (isset($filters["tasks"])) {
                $params->task = $filters["tasks"];
            }

            if (isset($filters["project_id"])) {
                $params->project_ids[] = $filters["project_id"];
            }

            if (isset($filters["tag_ids"])) {
                $params->tag_ids = Functions::explode(",", $filters["tag_ids"], 1000, ["trim", "intval"]);
            }

            if (isset($filters["status_ids"])) {
                $params->status_ids = Functions::explode(",", $filters["status_ids"], PHP_INT_MAX, ["trim", "intval"]);
            }

            if (isset($filters["responsible_id"])) {
                $params->users_ids[] = $filters["responsible_id"];
            }

            if (isset($filters["last_call_at"])) {
                $params->last_call_at = $filters["last_call_at"];
            }

            if (isset($filters["call_up"])) {
                $params->call_up = $filters["call_up"];
            }

            if (isset($filters["contact_created_at"])) {
                $params->created_at = Helper::unixtimeToDatePeriod($filters["contact_created_at"]);
            }

            $target_contacts = new ArrayCollection($contactRepository->findContacts($params)->getQuery()->getResult());
        }


        if ($target_contacts->count() == 0) {
            throw new ConflictException("The target contacts are not available.", "contacts_unavailable");
        }

        $project = null;
        if ($request->request->has("target_project")) {
            $project = $projectRepository->find($request->get("target_project", 0));
            if (!$project instanceof Project) {
                throw new ConflictException("Project unavailable", "project_unavailable");
            }
        }

        $new_date_time = null;
        if ($request->request->has("new_date")) {
            $new_date_time = new DateTime();
            $new_date_time->setTimestamp($request->get("new_date"));
        }

        /**
         * Итератор пользователей (получателей контактов)
         */
        $target_user_iterator = $target_users->getIterator();

        if($target_users->count() > $target_contacts->count()) {
            throw new UnprocessableEntity("Logical parameters count error", "logical_parameters_count_error");
        }


        /**
         * В цикле реализован механизм передачи контактов следующему пользователю.
         *
         * @var Contact $target_contact
         */
        foreach ($target_contacts as $target_contact) {

            if (!$target_user_iterator->current() instanceof User) {
                // Перехожу в начало массива
                $target_user_iterator->rewind();
            }

            /**@var User $targetUser */
            $targetUser = $target_user_iterator->current();

            // Устанавливаю нового владельца контакта.
            $target_contact->setOwner($targetUser);

            // Опционально меняем проект контакта.
            if ($project instanceof Project) {
                $target_contact->setProject($project);
                $target_contact->setLastCallAt(null);
            } else {
                // Передача истории

                $target_contact->getHistory()->forAll(function ($key, $entity) use ($targetUser) {
                    /** @var ContactHistory $entity */
                    $entity->setOwner($targetUser);

                    return true;
                });

                // Механизм передачи задач закреплённых за контактом
                $target_contact->getTasks()->forAll(function ($key, $task) use ($target_contact, $target_user_iterator) {

                    /** @var Task $task */
                    $task->setPerformer($target_user_iterator->current()); // Устанавливаю нового исполнителя.
                    $task->setContact($target_contact);
                    $task->setProject($target_contact->getProject()); // Текущий проект контакта передаём задаче.

                    return true;
                });
            }

            // Если требуется установить новую дату создания контакта
            if ($new_date_time instanceof DateTime) {
                $target_contact->setCreatedAt($new_date_time);
            }

            $target_user_iterator->next();
        }

        // Очистить слушателей ContactHistory при передаче истории.
        $metadata = $manager->getMetadataFactory()->getMetadataFor(ContactHistory::class);
        foreach ($metadata->entityListeners as $event => $listeners) {
            foreach ($listeners as $key => $listener) {
                unset($listeners[$key]);
            }
            $metadata->entityListeners[$event] = $listeners;
        }

        $manager->flush();

        $this->logInfo(LogActionType::CONTACT_TRANSFER, [
            "count" => $target_contacts->count(),
            "target_users" => $request->get("target_users")
        ]);

        return $this->json([
            "count" => $target_contacts->count() // Количество переданных контактов
        ]);
    }
}
