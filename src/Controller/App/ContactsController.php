<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Entity as Entity;
use App\Exception\Http as Http;
use App\Service as Service;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactsController extends AbstractController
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

        if ($this->isGranted("ROLE_ADMIN") || $this->isGranted("ROLE_CCM")) {
            $input->setParameters($request->query->all());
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
     * @param \App\Service\SSEPublisherService     $SSEPublisherService
     *
     * @return Response
     */
    public function patchContacts(
        int                         $contact_id,
        Request                     $request,
        CommandBus                  $commandBus,
        Service\SSEPublisherService $SSEPublisherService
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

        $SSEPublisherService->emit(
            name: "contact:updated",
            uuid: $this->getUser()->getUuid(),
            async: true
        );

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
     * @param \App\Service\SSEPublisherService     $SSEPublisherService
     *
     * @return Response
     */
    public function patchContactDetails(
        int                         $id,
        Request                     $request,
        CommandBus                  $commandBus,
        Service\SSEPublisherService $SSEPublisherService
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

        $SSEPublisherService->emit(
            name: "contact:updated",
            uuid: $this->getUser()->getUuid(),
            async: true
        );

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
     *     path="/contacts/by-number/{number}",
     *     methods={"GET"}
     * )
     * @param string                               $number
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return JsonResponse
     */
    public function getByPhoneNumber(
        string     $number,
        CommandBus $commandBus
    ): JsonResponse
    {
        return $this->json($commandBus
            ->get("ContactGetByPhoneNumber")
            ->setup(new Input([
                "number" => $number
            ]))
            ->validate()
            ->handle()
            ->getData()
        );
    }

    /**
     * @Route(
     *     path="/contacts/exists-phone-number/{phoneNumber}",
     *     methods={"GET"}
     * )
     * @param string                               $phoneNumber
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return JsonResponse
     */
    public function existsPhoneNumber(
        string     $phoneNumber,
        CommandBus $commandBus
    ): JsonResponse
    {
        return $this->json($commandBus
            ->get("ContactExistsByPhoneNumber")
            ->setup(new Input([
                "phone_number" => $phoneNumber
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
        if (!$this->isGranted("ROLE_ADMIN") && !$this->isGranted("ROLE_CCM")) {
            throw $this->createAccessDeniedException();
        }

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
     * @param int                              $contact_id
     * @param \App\Service\TasksService        $tasksService
     * @param \App\Service\SSEPublisherService $SSEPublisherService
     *
     * @return Response
     */
    public function closeAllTasks(
        int                         $contact_id,
        Service\TasksService        $tasksService,
        Service\SSEPublisherService $SSEPublisherService
    ): Response
    {
        $tasksService->closeAllByContactId($contact_id);

        $SSEPublisherService->emit(
            name: "tasks:changed",
            uuid: $this->getUser()->getUuid()
        );

        return new Response("", Response::HTTP_NO_CONTENT);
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

    /**
     *
     * @Route(
     *     path="/contacts/import",
     *     methods={"POST"}
     * )
     *
     * @param Request                     $request
     * @param \App\Service\ContactsImport $contactsImport
     *
     * @return JsonResponse
     * @throws \App\Exception\Http\AccessDeniedException
     * @throws \App\Exception\Http\BadRequestException
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     * @throws \libphonenumber\NumberParseException
     */
    public function importContacts(
        Request                $request,
        Service\ContactsImport $contactsImport
    ): Response
    {
        if (!$this->isGranted("ROLE_ADMIN") && !$this->isGranted("ROLE_CCM")) {
            throw $this->createAccessDeniedException();
        }

        $contactsImport->import($request);

        return new Response();
    }

    /**
     * @Route(
     *     path="/contacts/export",
     *     methods={"POST"}
     * )
     * @param Request                     $request
     * @param \App\Service\ContactsExport $contactsExport
     *
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     * @throws \App\Exception\Http\BadRequestException
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     */
    public function exportContacts(
        Request                $request,
        Service\ContactsExport $contactsExport
    ): BinaryFileResponse
    {
        if (!$this->isGranted("ROLE_ADMIN") && !$this->isGranted("ROLE_CCM")) {
            throw $this->createAccessDeniedException();
        }

        return $contactsExport->export($request);
    }
}
