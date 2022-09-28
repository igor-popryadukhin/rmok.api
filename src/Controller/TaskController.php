<?php

namespace App\Controller;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Repository\TaskRepository;
use App\Service\SSEPublisherService;
use App\Service\TasksService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
#[Route(path: '/tasks')]
class TaskController extends AbstractController
{
    /**
     * Вернёт список задач пользователя.
     */
    #[Route(methods: ['GET'])]
    public function getTasks(
        Request $request,
        CommandBus $commandBus
    ): JsonResponse {
        $input = new Input(array_merge([
            // параметры по умолчанию.
            'state' => 'pending',
        ], $request->query->all()));

        if (!$this->isGranted('ROLE_ADMIN') || !$this->isGranted('ROLE_CCM')) {
            $input->setParameter('project_id', $this->getUser()->getProject()->getId());
            $input->setParameter('owner_id', $this->getUser()->getId());
        }

        return $this->json($commandBus->get('TaskGet')
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * Возвращает количество открытых задач текущего пользователя.
     */
    #[Route(path: '/count/pending', methods: ['GET'])]
    public function taskPendingCount(
        TasksService $tasksService
    ): JsonResponse {
        return $this->json([
            'count' => $tasksService->count(
                user_id: $this->getUser()->getId(),
                project_id: $this->getUser()->getProject()?->getId() ?? 0,
                state: 'pending'
            ),
        ]);
    }

    #[Route(path: '/count/calculate', methods: ['POST'])]
    public function taskCalculateCount(
        Request $request,
        CommandBus $commandBus
    ): Response {
        $params = $request->request->all();

        // Внедрение параметр текущего проекта.
        foreach ($params as $key => $item) {
            if (!$this->isGranted('ROLE_ADMIN') || !$this->isGranted('ROLE_CCM')) {
                $params[$key]['params']['project_id'] = $this->getUser()->getProject()->getId();
                $params[$key]['params']['owner_id'] = $this->getUser()->getId();
            }
        }

        $input = new Input($params);

        return $this->json($commandBus
            ->get('TaskCalculateCount')
            ->setup($input)
            ->handle()
            ->getData());
    }

    /**
     * @throws ExceptionInterface
     */
    #[Route(path: '/{task_id}', methods: ['GET'])]
    public function getTaskById(
        int $task_id,
        TaskRepository $taskRepository,
        NormalizerInterface $normalizer
    ): JsonResponse {
        $task = $taskRepository->find($task_id);

        $tasksNormalized = $normalizer->normalize($task, null, [
            'performer', 'author', 'contact',
        ]);

        return $this->json($tasksNormalized);
    }

    /**
     * Редактирует задачу.
     */
    #[Route(
        path: '/{id}',
        methods: ['PATCH']
    )]
    public function editTask(
        int $id,
        Request $request,
        CommandBus $commandBus,
        SSEPublisherService $SSEPublisherService
    ): Response {
        $input = new Input(array_merge($request->request->all(), [
            'id' => $id,
        ]));

        $commandBus
            ->get('TaskEdit')
            ->setup($input)
            ->handle();

        $SSEPublisherService->emit(
            name: 'tasks:changed',
            uuid: $this->getUser()->getUuid()->toString()
        );

        return new Response();
    }

    /**
     * Создаёт задачу.
     */
    #[Route(
        methods: ['POST']
    )]
    public function createTasks(
        Request $request,
        CommandBus $commandBus,
        SSEPublisherService $SSEPublisherService
    ): Response {
        $data = $commandBus
            ->get('TaskCreate')
            ->setup(new Input($request->request->all()))
            ->validate()
            ->handle()
            ->getData();

        $SSEPublisherService->emit(
            name: 'tasks:changed',
            uuid: $this->getUser()->getUuid()->toString()
        );

        return $this->json($data, 201);
    }

    /**
     * Устанавливает статус задаче.
     */
    #[Route(
        path: '/{id}/{state}',
        methods: ['GET']
    )]
    public function setTaskState(
        int $id,
        string $state,
        CommandBus $commandBus,
        SSEPublisherService $SSEPublisherService
    ): Response {
        $commandBus
            ->get('TaskSetState')
            ->setup(new Input([
                'id' => $id,
                'state' => $state,
            ]))->handle();

        $SSEPublisherService->emit(
            name: 'tasks:changed',
            uuid: $this->getUser()->getUuid()->toString()
        );

        return new Response('', Response::HTTP_NO_CONTENT);
    }
}
