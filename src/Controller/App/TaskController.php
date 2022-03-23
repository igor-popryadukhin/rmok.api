<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\DBAL\LogActionType;
use App\Entity as Entity;
use App\Exception\Http as Http;
use App\Repository\TaskRepository;
use App\Service\SSEPublisherService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class TaskController
 *
 * @package App\Controller\App
 * @Route("/tasks")
 */
class TaskController extends AbstractController
{
    /**
     * Вернёт список задач пользователя.
     *
     * @Route(
     *     methods={"GET"}
     * )
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return JsonResponse
     * @throws \App\Exception\Http\ForbiddenException
     */
    public function getTasks(
        Request    $request,
        CommandBus $commandBus
    ): JsonResponse
    {
        $input = new Input(array_merge([
            // параметры по умолчанию.
            "state" => "pending"
        ], $request->query->all()));

        if (!$this->isGranted("ROLE_ADMIN") || !$this->isGranted("ROLE_CCM")) {
            $input->setParameter("project_id", $this->getUser()->getProject()->getId());
            $input->setParameter("owner_id", $this->getUser()->getId());
        }

        return $this->json($commandBus->get("TaskGet")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * Возвращает количество открытых задач текущего пользователя.
     *
     * @Route(
     *     path="/count/pending",
     *     methods={"GET"}
     * )
     * @param CommandBus $commandBus
     *
     * @return JsonResponse
     * @throws \App\Exception\Http\ForbiddenException
     */
    public function taskPendingCount(
        CommandBus $commandBus
    ): JsonResponse
    {
        $input = new Input();

        // Если у оператора не выбран проект, запрещаем дальнейшее действие.
        if (!$this->getUser()->getProject() instanceof Entity\Project) {
            throw new Http\ForbiddenException("Access denied, project required!");
        }

        // Задачи текущего проекта.
        $input->setParameter("project_id", $this->getUser()->getProject()->getId());
        // Только мои задачи.
        $input->setParameter("owner_id", $this->getUser()->getId());

        $count = $commandBus
            ->get("TaskPendingCount")
            ->setup($input)
            ->handle()
            ->getData();

        return $this->json([
            "count" => $count
        ]);
    }


    /**
     *
     * @Route(
     *     path="/count/calculate",
     *     methods={"POST"}
     * )
     * @param Request                              $request
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function taskCalculateCount(
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $params = $request->request->all();

        // Внедрение параметр текущего проекта.
        foreach ($params as $key => $item) {
            if (!$this->isGranted("ROLE_ADMIN") || !$this->isGranted("ROLE_CCM")) {
                $params[$key]["params"]["project_id"] = $this->getUser()->getProject()->getId();
                $params[$key]["params"]["owner_id"] = $this->getUser()->getId();
            }
        }

        $input = new Input($params);

        return $this->json($commandBus
            ->get("TaskCalculateCount")
            ->setup($input)
            ->handle()
            ->getData());
    }

    /**
     * @Route(
     *     path="/{task_id}",
     *     methods={"GET"}
     * )
     * @param int                 $task_id
     * @param TaskRepository      $taskRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getTaskById(
        int                 $task_id,
        TaskRepository      $taskRepository,
        NormalizerInterface $normalizer
    ): JsonResponse
    {
        $task = $taskRepository->find($task_id);

        $tasksNormalized = $normalizer->normalize($task, null, [
            "performer", "author", "contact"
        ]);

        return $this->json($tasksNormalized);
    }

    /**
     * Редактирует задачу.
     * @Route(
     *     path="/{tasks_id}",
     *     methods={"PATCH"}
     * )
     *
     * @param int                                  $tasks_id
     * @param Request                              $request
     * @param \App\Component\CommandBus\CommandBus $commandBus
     * @param \App\Service\SSEPublisherService     $SSEPublisherService
     *
     * @return Response
     */
    public function edit(
        int                 $tasks_id,
        Request             $request,
        CommandBus          $commandBus,
        SSEPublisherService $SSEPublisherService
    ): Response
    {
        $input = new Input(array_merge($request->request->all(), [
            "id" => $tasks_id
        ]));

        $commandBus
            ->get("TaskEdit")
            ->setup($input)
            ->handle();

        $SSEPublisherService->emit(
            name: "tasks:changed",
            uuid: $this->getUser()->getUuid()
        );

        return new Response();
    }

    /**
     * Создаёт задачу.
     *
     * @Route(
     *     methods={"POST"}
     * )
     * @param Request                              $request
     * @param \App\Component\CommandBus\CommandBus $commandBus
     * @param \App\Service\SSEPublisherService     $SSEPublisherService
     *
     * @return Response
     */
    public function create(
        Request             $request,
        CommandBus          $commandBus,
        SSEPublisherService $SSEPublisherService
    ): Response
    {
        $data = $commandBus
            ->get("TaskCreate")
            ->setup(new Input($request->request->all()))
            ->validate()
            ->handle()
            ->getData();

        $SSEPublisherService->emit(
            name: "tasks:changed",
            uuid: $this->getUser()->getUuid()
        );

        return $this->json($data, 201);
    }

    /**
     * Устанавливает статус задаче.
     *
     * @Route(
     *     path="/{task_id}/{state}",
     *     methods={"GET"}
     * )
     * @param int                              $task_id
     * @param string                           $state
     * @param CommandBus                       $commandBus
     * @param \App\Service\SSEPublisherService $SSEPublisherService
     *
     * @return JsonResponse
     */
    public function setState(
        int                 $task_id,
        string              $state,
        CommandBus          $commandBus,
        SSEPublisherService $SSEPublisherService
    ): JsonResponse
    {
        $commandBus
            ->get("TaskSetState")
            ->setup(new Input([
                "task_id" => $task_id,
                "state" => $state,
            ]))->handle();

        $SSEPublisherService->emit(
            name: "tasks:changed",
            uuid: $this->getUser()->getUuid()
        );

        return $this->json([
            "message" => "Successfully"
        ]);
    }
}
