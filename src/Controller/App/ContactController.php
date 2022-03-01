<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\DBAL\ContactDetailsType;
use App\Entity as Entity;
use App\Entity\Contact;
use App\Exception\Http as Http;
use App\Message\CloseAllTasks;
use App\Repository\ContactRepository;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface as ExceptionInterfaceAlias;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactController extends AbstractController
{
    /**
     * @Route(
     *     path="/contacts",
     *     methods={"GET"}
     * )
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return JsonResponse
     * @throws \App\Exception\Http\ForbiddenException
     */
    public function getContacts(
        Request    $request,
        CommandBus $commandBus
    ): JsonResponse
    {
        $input = new Input();

        if ($this->isGranted("CONTACTS_VIEW_ALL")) {
            $input->setParameters($request->query->all());
        } else if ($this->isGranted("CONTACTS_VIEW_ONLY_GROUP")) {
            // Если руководитель группы, устанавливаю параметр user_group_id
            // TODO: Исправить!
//            if (!$this->getUser()->getGroups() instanceof UserGroup) {
//                throw new Http\ForbiddenException("To access the list, you need to join the group.");
//            }
//
//            $input->setParameters($request->query->all());
//            $input->setParameter("user_group_id", $this->getUser()->getGroups()->getId());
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
     *     path="/contacts",
     *     methods={"POST"}
     * )
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function createContact(
        Request    $request,
        CommandBus $commandBus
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
     *     path="/contacts/{contact_id}",
     *     methods={"PATCH"}
     * )
     * @param int                                  $contact_id
     * @param Request                              $request
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return Response
     */
    public function patchContacts(
        int        $contact_id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input();
        $input->setParameters($request->request->all());
        $input->setParameter("id", $contact_id);

        $commandBus
            ->get("ContactEdit")
            ->setup($input)
            ->validate()
            ->handle();

        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * Обновляет контактные данные контакта.
     *
     * @Route(
     *     path="/contacts/contact-details/{id}",
     *     methods={"PATCH"}
     * )
     * @param int                                  $id
     * @param Request                              $request
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return Response
     */
    public function patchContactDetails(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input();
        $input->setParameters($request->toArray());
        $input->setParameter("id", $id);

        $commandBus
            ->get("ContactDetailsEdit")
            ->setup($input)
            ->validate()
            ->handle();

        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * Возвращает информацию о контакте по его идентификатору.
     *
     * @Route(
     *     path="/contacts/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                                  $id Идентификатор контакта.
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return JsonResponse
     */
    public function getById(
        int        $id,
        CommandBus $commandBus
    ): JsonResponse
    {
        return $this->json($commandBus
            ->get("ContactGetById")
            ->setup(new Input([
                "id" => $id
            ]))
            ->validate()
            ->handle()
            ->getData()
        );
    }

    /**
     * @Route(
     *     path="/contacts/{id}/tasks",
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
        int        $id,
        Request    $request,
        CommandBus $commandBus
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
     *     path="/contacts/by-number/{number}",
     *     methods={"GET"}
     * )
     * @param string                               $number
     * @param ContactRepository                    $contactRepository
     * @param NormalizerInterface                  $normalizer
     * @param \Doctrine\ORM\EntityManagerInterface $entityManager
     *
     * @return JsonResponse
     * @throws \App\Exception\Http\BadRequestException
     * @throws \Doctrine\ORM\NonUniqueResultException
     * @throws ExceptionInterfaceAlias
     * @throws \libphonenumber\NumberParseException
     */
    public function getByPhoneNumber(
        string                 $number,
        ContactRepository      $contactRepository,
        NormalizerInterface    $normalizer,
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
     *     path="/contacts",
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
     *     path="/contacts/transfer",
     *     methods={"POST"}
     * )
     *
     * @param Request                              $request
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return Response
     */
    public function transfer(
        Request    $request,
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
     *     path="/contacts/{contact_id}/tasks/close-all",
     *     methods={"GET"}
     * )
     * @param int                                              $contact_id
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     *
     * @return Response
     */
    public function closeAllTasks(
        int                 $contact_id,
        MessageBusInterface $messageBus
    ): Response
    {
        // Закроет все задачи
        $messageBus->dispatch(new CloseAllTasks($contact_id));

        return new Response("", Response::HTTP_ACCEPTED);
    }

    /**
     *
     *
     * @Route(
     *     path="/contacts/channels/{channel_id}",
     *     methods={"GET"}
     * )
     *
     * @param int                                  $channel_id
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return Response
     */
    public function setChannel(
        int        $channel_id,
        CommandBus $commandBus
    ): Response
    {
        $commandBus
            ->get("ContactSetChannel")
            ->setup(new Input([
                "channel_id" => $channel_id
            ]))
            ->validate()
            ->handle();

        return new Response("", Response::HTTP_NO_CONTENT);
    }
}
