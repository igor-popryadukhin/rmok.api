<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\DBAL\ConnectionException;
use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Src\DBAL\LogActionType;
use Src\Entity as Entity;
use Src\Entity\Contact;
use Src\Entity\ContactEmail;
use Src\Entity\ContactPhone;
use Src\Entity\ContactTag;
use Src\Entity\User;
use Src\Entity\UserGroup;
use Src\Exception\Http as Http;
use Src\Message\CloseAllTasks;
use Src\Repository\ContactPhoneRepository;
use Src\Repository\ContactRepository;
use Src\Repository\ContactTagRepository;
use Src\Service\LibPhoneNumber;
use Src\Service\TimeZoneByPhone;
use Src\Validator\PropertyValidator\Constraints\ContactScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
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
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return JsonResponse
     * @throws \Src\Exception\Http\ForbiddenException
     */
    public function getContacts(
        Request             $request,
        CommandBus          $commandBus
    ): JsonResponse
    {
        $input = new Input();

        if ($this->isGranted("ROLE_ADMIN") || $this->isGranted("ROLE_RCC")) {
            $input->setParameters($request->query->all());
        } else if ($this->isGranted("ROLE_TEAM_LEADER")) {
            // Если руководитель группы, устанавливаю параметр user_group_id
            if (!$this->getUser()->getGroup() instanceof UserGroup) {
                throw new Http\ForbiddenException("To access the list, you need to join the group.");
            }

            $input->setParameters($request->query->all());

            // Руководитель группы видит только свои проекты.
            $input->setParameter("user_group_id", $this->getUser()->getGroup()->getId());
        } else {

            if (!$this->getUser()->getProject() instanceof Entity\Project) {
                // Если у оператора не выбран проект, запрещаем дальнейшее действие.
                throw new Http\ForbiddenException("Access denied, project required!");
            }

            $input->setParameters($request->query->all());

            // Все остальные (операторы) получают только свои контакты активного проекта.
            $input->setParameter("project_id", $this->getUser()->getProject()->getId());
            $input->setParameter("owner_id", $this->getUser()->getId());
        }


        // Поиск исключительно по номеру телефона
        if (preg_match("/^[0-9+]+/s", $request->get("q", ""))) {
            $data = $commandBus
                ->get("ContactFindByPhoneNumber")
                ->setup(new Input([
                    "q" => $request->get("q", ""),
                    "order_by" => $request->get("order_by", "by_name"),
                    "order_direction" => $request->get("order_direction", "asc")
                ]))
                ->validate()
                ->handle()
                ->getData();

            return $this->json($data);
        }

        // Только новые контакты
        if ($request->get("only_new", false)) {
            $data = $commandBus->get("ContactsGetListOfNew")
                ->setup(new Input([
                    "offset" => $request->get("offset", 0),
                    "count" => $request->get("count", 50)
                ]))
                ->validate()
                ->handle()
                ->getData();

            return $this->json($data);
        }

        // Очередь лидов
        if ($request->get("queue_leads", false)) {
            $data = $commandBus->get("ContactGetQueueList")
                ->setup(new Input([
                    "offset" => $request->get("offset", 0),
                    "count" => $request->get("count", 50)
                ]))
                ->validate()
                ->handle()
                ->getData();

            return $this->json($data);
        }

        // Обычный поиск
        $data = $commandBus->get("ContactGet")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData();

        return $this->json($data);
    }

    /**
     * @Route(
     *     methods={"POST"}
     * )
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function createContact(
        Request     $request,
        CommandBus  $commandBus
    ): Response
    {
        $input = new Input();
        $input->setParameters($request->request->all());

        return $this->json($commandBus
            ->get("ContactCreate")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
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
     * @throws Http\BadRequestException
     * @throws Http\UnprocessableEntity
     * @throws Http\ConflictException|ConnectionException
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
                        throw new Http\UnprocessableEntity("Tag \"{$item["name"]}\" not unique", "tag_not_unique");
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
            throw new Http\ConflictException("Contact update error", "update_contacts_error");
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
     * @throws Http\NotFoundException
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
            throw new Http\NotFoundException($translator->trans("Contact not found.", [], null, $request->getLocale()), "contact_not_found");
        }

        $contactPhone = $contactPhoneRepository->find($phone_number_id);

        if (!$contactPhone instanceof ContactPhone) {
            throw new Http\NotFoundException($translator->trans("The phone number was not found.", [], null, $request->getLocale()), "phone_number_not_found");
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
     * @throws Http\NotFoundException
     * @throws NumberParseException
     * @throws Http\ForbiddenException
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
            throw new Http\NotFoundException("If the error persists, contact your service representative.", "contact_not_found");
        }

        // Оператор или Рук. группы
        // Запретить проходить по прямой ссылке ОП не своего контакта
        if (
            !(
                $this->isGranted("ROLE_ADMIN")
                || $this->isGranted("ROLE_RCC")
                || $this->isGranted("ROLE_TEAM_LEADER")
            ) ||
            $this->isGranted("ROLE_TEAM_LEADER")
        ) {

            if (
                !($contact->getOwner() instanceof User) ||
                $contact->getOwner()->getId() !== $this->getUser()->getId()
            ) {
                throw new Http\ForbiddenException("To get access to a contact, you need to become the owner.");
            }
        }

        $contactsNormalized = $normalizer->normalize($contact, null, [
            "phones",
            "default_phone",
            "emails",
            "last_status",
            "tags",
            "owner",
            "project" => [
                "statuses",
                "scenario"
            ]
        ]);

        // Вычисление временной зоны контакта по номеру телефона.
        // TODO: Это вызывает исключение RuntimeException в  /var/www/app.rmok/vendor/giggsey/libphonenumber-for-php/src/MultiFileMetadataSourceImpl.php:95
//        if (key_exists("phones", $contactsNormalized)) {
//            $phones = $contactsNormalized["phones"];
//            if ($phones instanceof ArrayCollection) {
//                if ($phones->count() > 0) {
//                    $phone = $phones->first();
//                    if (key_exists("raw", $phone)) {
//                        $contactsNormalized["tz"] = $timeZoneByPhone->getTimeZoneByPhone($phone["raw"]);
//                    }
//                }
//            }
//        }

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
     * @throws \Src\Exception\Http\BadRequestException
     * @throws \Src\Exception\Http\NotFoundException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function getByPhoneNumber(
        string $number,
        ContactRepository $contactRepository,
        NormalizerInterface $normalizer,
        LibPhoneNumber $libPhoneNumber
    ): JsonResponse
    {
        if (!$libPhoneNumber->validate($number)) {
            throw new Http\BadRequestException('The phone number is incorrect', 'invalid_phone_number');
        }
        $phoneNumber = $libPhoneNumber->parsePhoneNumber($number);
        $phoneUtils = $libPhoneNumber->getPhoneUtil();

        $contact = $contactRepository->findByPhoneNumber(
            $phoneUtils->format($phoneNumber, PhoneNumberFormat::E164)
        );

        if (!$contact instanceof Contact) {
            throw new Http\NotFoundException("Contact not found", "contact_not_found");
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
     * @throws \Src\Exception\Http\NotFoundException
     */
    public function delete(
        int $id,
        ContactRepository $contactRepository,
        EntityManagerInterface $manager
    )
    {
        // $this->denyAccessUnlessGranted(ContactVoter::DELETE, Contact::class);

        $contact = $contactRepository->find($id);

        if (!$contact instanceof Contact) {
            throw new Http\NotFoundException("Contact not found", "contact_not_found");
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
     * @param Request                              $request
     * @param \Src\Component\CommandBus\CommandBus $commandBus
     *
     * @return Response
     */
    public function transfer(
        Request $request,
        CommandBus $commandBus
    ): Response
    {
        $this->denyAccessUnlessGranted("TRANSFER_CONTACTS");

        $commandBus
            ->get("ContactTransfer")
            ->setup(new Input($request->request->all()))
            ->validate()
            ->handle();

        return new Response("", Response::HTTP_ACCEPTED);
    }


    /**
     * Закроет все задачи контакта.
     *
     * @Route(
     *     path="/{contact_id}/tasks/close-all",
     *     methods={"GET"}
     * )
     * @param int                                              $contact_id
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     *
     * @return Response
     */
    public function closeAllTasks(
        int $contact_id,
        MessageBusInterface $messageBus
    ): Response
    {
        // Закроет все задачи
        $messageBus->dispatch(new CloseAllTasks($contact_id));

        return new Response("", Response::HTTP_ACCEPTED);
    }
}
