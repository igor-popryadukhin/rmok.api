<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\DBAL\ContactDetailsType;
use App\DBAL\LogActionType;
use App\Entity as Entity;
use App\Entity\Contact;
use App\Entity\UserGroup;
use App\Exception\Http as Http;
use App\Message\CloseAllTasks;
use App\Repository\ContactRepository;
use App\Repository\ContactTagRepository;
use App\Service\LibPhoneNumber;
use App\Validator\PropertyValidator\Constraints\ContactScheme;
use App\Validator\PropertyValidator\PropertyValidator;
use Doctrine\Common\Collections\Criteria;
use Doctrine\DBAL\ConnectionException;
use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class ContactController
 *
 * @package App\Controller\App
 * @Route("/contacts")
 */
class ContactController extends AbstractController
{
    /**
     * @Route(
     *     methods={"GET"}
     * )
     * @param Request                                 $request
     * @param CommandBus                              $commandBus
     * @param \Symfony\Contracts\Cache\CacheInterface $asyncCache
     *
     * @return JsonResponse
     * @throws \App\Exception\Http\ForbiddenException
     */
    public function getContacts(
        Request                 $request,
        CommandBus              $commandBus
    ): JsonResponse
    {
        $input = new Input();

        if ($this->isGranted("CONTACTS_VIEW_ALL")) {
            $input->setParameters($request->query->all());
        } else if ($this->isGranted("CONTACTS_VIEW_ONLY_GROUP")) {
            // Если руководитель группы, устанавливаю параметр user_group_id
            if (!$this->getUser()->getGroup() instanceof UserGroup) {
                throw new Http\ForbiddenException("To access the list, you need to join the group.");
            }

            $input->setParameters($request->query->all());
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

        // Очередь лидов
        if ($request->get("queue", false)) {
            if (!$this->getUser()->getProject() instanceof Entity\Project) {
                throw new Http\ForbiddenException("Для получения списка, требуется установить проект.");
            }
            $data = $commandBus->get("ContactGetQueueList")
                ->setup(new Input([
                    "owner_id" => $this->getUser()->getId(),
                    "project_id" => $this->getUser()->getProject()->getId(),
                    "offset" => $request->get("offset", 0),
                    "count" => $request->get("count", 30)
                ]))
                ->validate()
                ->handle()
                ->getData();

            return $this->json($data);
        }

        $responseData = $commandBus
            ->get("ContactGet")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData();

        return $this->json($responseData);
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

            // TODO: Допилить изменение контакта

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
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                                  $id
     * @param \Doctrine\ORM\EntityManagerInterface $entityManager
     * @param ContactRepository                    $contactRepository
     * @param NormalizerInterface                  $normalizer
     *
     * @return JsonResponse
     * @throws \App\Exception\Http\NotFoundException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function getById(
        int                    $id,
        EntityManagerInterface $entityManager,
        ContactRepository      $contactRepository,
        NormalizerInterface    $normalizer
    ): JsonResponse
    {
        $contact = $contactRepository->find($id);

        if (!$contact instanceof Contact) {
            throw new Http\NotFoundException("If the error persists, contact your service representative.", "contact_not_found");
        }

        if (is_null($contact->getContactDetailsDefault())) {
            /*
             * Назначаю номер телефона по умолчанию если не установлен.
             */
            $contact->setContactDetailsDefault(
                $contact->getContactDetails()
                    ->matching(Criteria::create()
                        ->andWhere(Criteria::expr()
                            ->eq("type", ContactDetailsType::PHONE))
                    )->first()
            );

            $entityManager->flush();
        }

        $contactsNormalized = $normalizer->normalize($contact, null, [
            "contact_details",
            "contact_details_default",
            "last_status",
            "tags",
            "owner",
            "scenario",
            "project" => [
                "statuses",
                "scenario"
            ]
        ]);

        return $this->json($contactsNormalized);
    }

    /**
     * @Route(
     *     path="/{id}/tasks",
     *     requirements={"id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                                       $id
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \App\Component\CommandBus\CommandBus      $commandBus
     *
     * @return JsonResponse
     */
    public function getTasks(
        int $id,
        Request     $request,
        CommandBus  $commandBus
    ): JsonResponse
    {
        $input = new Input($request->query->all());
        $input->setParameter("contact_id", $id);
        return $this->json($commandBus
            ->get("TaskGet")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData()
        );
    }


    /**
     * @Route(
     *     path="/by-number/{number}",
     *     methods={"GET"}
     * )
     * @param string                               $number
     * @param ContactRepository                    $contactRepository
     * @param NormalizerInterface                  $normalizer
     * @param LibPhoneNumber                       $libPhoneNumber
     * @param \Doctrine\ORM\EntityManagerInterface $entityManager
     *
     * @return JsonResponse
     * @throws \App\Exception\Http\BadRequestException
     * @throws \Doctrine\ORM\NonUniqueResultException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \libphonenumber\NumberParseException
     */
    public function getByPhoneNumber(
        string                 $number,
        ContactRepository      $contactRepository,
        NormalizerInterface    $normalizer,
        LibPhoneNumber         $libPhoneNumber,
        EntityManagerInterface $entityManager
    ): JsonResponse
    {
        $phoneNumber = PhoneNumberUtil::getInstance()->parse($number, "RU");

        if (!PhoneNumberUtil::getInstance()->isValidNumber($phoneNumber)) {
            throw new Http\BadRequestException("The phone number is incorrect");
        }

        $contact = $contactRepository
            ->findByPhoneNumber(PhoneNumberUtil::getInstance()
                ->format($phoneNumber, PhoneNumberFormat::E164),
                $this->getUser()->getId()
            );

        if (!$contact instanceof Contact) {
            $contact = new Contact($this->getUser());

            $contactDetails = new Entity\ContactDetails(
                $contact,
                ContactDetailsType::PHONE,
                PhoneNumberUtil::getInstance()->format($phoneNumber, PhoneNumberFormat::E164)
            );
            $contactDetails->setLabel("Персональный");

            $contact->getContactDetails()->add($contactDetails);
            $contact->setProject($this->getUser()->getProject());

            $entityManager->persist($contact);
            $entityManager->flush();
        }

        return $this->json($normalizer->normalize($contact, null, [
            "contact_details",
            "contact_details_default",
            "last_status",
            "tags",
            "owner",
            "project" => [
                "statuses",
                "scenario"
            ]
        ]));
    }


    /**
     * @Route(
     *     methods={"DELETE"}
     * )
     * @param \App\Component\CommandBus\CommandBus      $commandBus
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @return Response
     */
    public function delete(CommandBus $commandBus, Request $request): Response
    {
        $commandBus
            ->get("ContactDelete")
            ->setup(new Input($request->query->all()))
            ->validate()
            ->handle();

        return new Response("", Response::HTTP_ACCEPTED);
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
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return Response
     */
    public function transfer(
        Request $request,
        CommandBus $commandBus
    ): Response
    {
        $this->denyAccessUnlessGranted("CONTACTS_TRANSFER");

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
