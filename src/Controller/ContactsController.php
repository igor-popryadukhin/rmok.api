<?php

namespace App\Controller;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Entity;
use App\Exception\Http\BadRequestException;
use App\Exception\Http\ForbiddenException;
use App\Service\ContactsExport;
use App\Service\ContactsImport;
use App\Service\SSEPublisherService;
use App\Service\TasksService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactsController extends AbstractController
{
    /**
     * @throws BadRequestException
     * @throws ContainerExceptionInterface
     * @throws ForbiddenException
     * @throws NotFoundExceptionInterface
     */
    #[Route(
        path: '/contacts',
        methods: ['GET']
    )]
    public function getContacts(
        Request $request,
        CommandBus $commandBus
    ): JsonResponse {
        $input = new Input();

        if ($this->isGranted('ROLE_ADMIN') || $this->isGranted('ROLE_CCM')) {
            $input->setParameters($request->query->all());
        } else {
            if (!$this->getUser()->getProject() instanceof Entity\Project) {
                // Если у оператора не выбран проект, запрещаем дальнейшее действие.
                throw new ForbiddenException('Access denied, project required!');
            }

            $input->setParameters($request->query->all());

            // Все остальные (операторы) получают только свои контакты активного проекта.
            $input->setParameter('project_id', $this->getUser()->getProject()->getId());
            $input->setParameter('owner_id', $this->getUser()->getId());
        }

        return $this->json($commandBus
            ->get('ContactGet')
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    #[Route(
        path: '/contacts',
        methods: ['POST']
    )]
    public function createContact(
        Request $request,
        CommandBus $commandBus
    ): Response {
        $input = new Input();
        $input->setParameters($request->request->all());

        return $this->json($commandBus
            ->get('ContactCreate')
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    #[Route(
        path: '/contacts/{id}',
        methods: ['PATCH']
    )]
    public function patchContacts(
        int $id,
        Request $request,
        CommandBus $commandBus,
        SSEPublisherService $SSEPublisherService
    ): Response {
        $input = new Input($request->request->all());
        $input->setParameter('id', $id);

        $commandBus
            ->get('ContactEdit')
            ->setup($input)
            ->validate()
            ->handle();

        $SSEPublisherService->emit(
            name: 'contact:updated',
            uuid: $this->getUser()->getUuid()->toString(),
            async: true
        );

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    /**
     * Обновляет контактные данные контакта.
     */
    #[Route(
        path: '/contacts/contact-details/{id}',
        methods: ['PATCH']
    )]
    public function patchContactDetails(
        int $id,
        Request $request,
        CommandBus $commandBus,
        SSEPublisherService $SSEPublisherService
    ): Response {
        $input = new Input($request->request->all());
        $input->setParameter('id', $id);

        $commandBus
            ->get('ContactDetailsEdit')
            ->setup($input)
            ->validate()
            ->handle();

        $SSEPublisherService->emit(
            name: 'contact:updated',
            uuid: $this->getUser()->getUuid()->toString(),
            async: true
        );

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    /**
     * Возвращает информацию о контакте по его идентификатору.
     */
    #[Route(
        path: '/contacts/{id}',
        methods: ['GET']
    )]
    public function getContactById(
        string $id,
        CommandBus $commandBus
    ): JsonResponse {
        return $this->json(
            $commandBus
            ->get('ContactGetById')
            ->setup(new Input([
                'id' => $id,
            ]))
            ->validate()
            ->handle()
            ->getData()
        );
    }

    #[Route(
        path: '/contacts/by-number/{number}',
        methods: ['GET']
    )]
    public function getByPhoneNumber(
        string $number,
        CommandBus $commandBus
    ): JsonResponse {
        return $this->json(
            $commandBus
            ->get('ContactGetByPhoneNumber')
            ->setup(new Input([
                'number' => $number,
            ]))
            ->validate()
            ->handle()
            ->getData()
        );
    }

    #[Route(
        path: '/contacts/exists-phone-number/{phoneNumber}',
        methods: ['GET']
    )]
    public function existsPhoneNumber(
        string $phoneNumber,
        CommandBus $commandBus
    ): JsonResponse {
        return $this->json(
            $commandBus
            ->get('ContactExistsByPhoneNumber')
            ->setup(new Input([
                'phone_number' => $phoneNumber,
            ]))
            ->validate()
            ->handle()
            ->getData()
        );
    }

    #[Route(
        path: '/contacts/{id}/tasks',
        methods: ['GET']
    )]
    public function getContactsTasks(
        string $id,
        Request $request,
        CommandBus $commandBus
    ): JsonResponse {
        $input = new Input($request->query->all());
        $input->setParameter('contact_id', $id);

        return $this->json(
            $commandBus
            ->get('TaskGet')
            ->setup($input)
            ->validate()
            ->handle()
            ->getData()
        );
    }

    #[Route(
        path: '/contacts',
        methods: ['DELETE']
    )]
    public function delete(CommandBus $commandBus, Request $request): Response
    {
        $commandBus
            ->get('ContactDelete')
            ->setup(new Input($request->query->all()))
            ->validate()
            ->handle();

        return new Response('', Response::HTTP_ACCEPTED);
    }

    /**
     * Выполнить передачу контактов по заданным параметрам.
     */
    #[Route(
        path: '/contacts/transfer',
        methods: ['POST']
    )]
    public function transfer(
        Request $request,
        CommandBus $commandBus
    ): Response {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_CCM')) {
            throw $this->createAccessDeniedException();
        }

        $commandBus
            ->get('ContactTransfer')
            ->setup(new Input($request->request->all()))
            ->validate()
            ->handle();

        return new Response('', Response::HTTP_ACCEPTED);
    }

    /**
     * Закроет все задачи контакта.
     */
    #[Route(
        path: '/contacts/{contact_id}/tasks/close-all',
        methods: ['GET']
    )]
    public function closeAllTasks(
        int $contact_id,
        TasksService $tasksService,
        SSEPublisherService $SSEPublisherService
    ): Response {
        $tasksService->closeAllByContactId($contact_id);

        $SSEPublisherService->emit(
            name: 'tasks:changed',
            uuid: $this->getUser()->getUuid()->toString()
        );

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    #[Route(
        path: '/contacts/channels/{channel_id}',
        methods: ['GET']
    )]
    public function setChannel(
        int $channel_id,
        CommandBus $commandBus
    ): Response {
        $commandBus
            ->get('ContactSetChannel')
            ->setup(new Input([
                'channel_id' => $channel_id,
            ]))
            ->validate()
            ->handle();

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    #[Route(
        path: '/contacts/import',
        methods: ['POST']
    )]
    public function importContacts(
        Request $request,
        ContactsImport $contactsImport
    ): Response {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_CCM')) {
            throw $this->createAccessDeniedException();
        }

        $contactsImport->import($request);

        return new Response();
    }

    #[Route(path: '/contacts/export', methods: ['POST'])]
    public function exportContacts(
        Request $request,
        ContactsExport $contactsExport
    ): BinaryFileResponse {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_CCM')) {
            throw $this->createAccessDeniedException();
        }

        return $contactsExport->export($request);
    }
}
