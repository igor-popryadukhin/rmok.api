<?php

namespace Src\Controller\App;

use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Src\DBAL\LogActionType;
use Src\Entity as Entity;
use Src\Exception\Http as Http;
use Src\Message\CalculateTaskPendingCount;
use Src\Repository\TaskRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class TaskController
 *
 * @package Src\Controller\App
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
     * @param Request                                                      $request
     * @param CommandBus                                                   $commandBus
     * @param \Symfony\Component\Serializer\Normalizer\NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \Src\Exception\Http\ForbiddenException
     */
    public function getTasks(
        Request             $request,
        CommandBus          $commandBus,
        NormalizerInterface $normalizer
    ): JsonResponse
    {
        $input = new Input($request->query->all());

        // Можем просматривать только свои задачи, не запрашиваем задачи контакта
        if (!$input->hasParameter("contact_id")) {
            $input->setParameter("owner_id", $this->getUser()->getId());
        }

        // Если у оператора не выбран проект, запрещаем дальнейшее действие.
        if (!$this->getUser()->getProject() instanceof Entity\Project) {
            throw new Http\ForbiddenException("Access denied, project required!");
        }

        // Все остальные (операторы) получают только свои контакты в разрезе проекта.
        $input->setParameter("project_id", $this->getUser()->getProject()->getId());

        /** @var \Doctrine\ORM\Tools\Pagination\Paginator $paginator */
        $paginator = $commandBus->get("TaskGet")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData();

        return $this->json([
            "meta" => [
                "count" => $paginator->count()
            ],
            "data" => $normalizer->normalize($paginator->getQuery()->getResult())
        ]);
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
     * @throws \Src\Exception\Http\ForbiddenException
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
     * @param Request                                          $request
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     * @throws \Src\Exception\Http\ForbiddenException
     */
    public function taskCalculateCount(
        Request             $request,
        MessageBusInterface $messageBus
    ): Response
    {
        // TODO: Здесь нужно валидировать входящие параметры.
        $params = $request->request->all();

        // Если у оператора не выбран проект, запрещаем дальнейшее действие.
        if (!$this->getUser()->getProject() instanceof Entity\Project) {
            throw new Http\ForbiddenException("Access denied, project required!");
        }

        // Внедрение параметр текущего проекта.
        foreach ($params as $key => $item) {
            $params[$key]["params"]["project_id"] = $this->getUser()->getProject()->getId();
        }

        /*
            Когда будет произведён подсчёт количества задач,
            данные будут переданы в SSE концентратор, для доставки клиенту
        */
        $messageBus->dispatch(new CalculateTaskPendingCount($this->getUser()->getId(), $params));

        return new Response("", Response::HTTP_ACCEPTED);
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
        int $task_id,
        TaskRepository $taskRepository,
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
     * @Route(
     *     path="/{tasks_ids}",
     *     methods={"DELETE"}
     * )
     * @param string                 $tasks_ids
     * @param TaskRepository         $taskRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     */
    public function delete(
        string $tasks_ids,
        TaskRepository $taskRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $ids = explode(",", $tasks_ids);

        foreach ($ids as $id) {
            $task = $taskRepository->find(trim($id));

            if ($task instanceof Entity\Task) {
                $entityManager->remove($task);
            }

        }

        $entityManager->flush();

        $this->logInfo(LogActionType::TASK_DELETE, [
            "id" => $tasks_ids
        ]);

        return new Response("", Response::HTTP_NO_CONTENT);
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
     * @param \Src\Component\CommandBus\CommandBus $commandBus
     *
     * @return Response
     */
    public function edit(
        int $tasks_id,
        Request $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input(array_merge($request->request->all(), [
            "id" => $tasks_id
        ]));

        $commandBus
            ->get("TaskEdit")
            ->setup($input)
            ->handle();

        return new Response();
    }

    /**
     * Создаёт задачу.
     *
     * @Route(
     *     methods={"POST"}
     * )
     * @param Request                              $request
     * @param \Src\Component\CommandBus\CommandBus $commandBus
     *
     * @return Response
     */
    public function create(
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $data = $commandBus
            ->get("TaskCreate")
            ->setup(new Input($request->request->all()))
            ->validate()
            ->handle()
            ->getData();

        return $this->json($data, 201);
    }

    /**
     * Устанавливает статус задаче.
     *
     * @Route(
     *     path="/{task_id}/{state}",
     *     methods={"GET"}
     * )
     * @param int        $task_id
     * @param string     $state
     * @param CommandBus $commandBus
     *
     * @return JsonResponse
     */
    public function setState(
        int        $task_id,
        string     $state,
        CommandBus $commandBus
    ): JsonResponse
    {
        $commandBus
            ->get("TaskSetState")
            ->setup(new Input([
                "task_id" => $task_id,
                "state" => $state,
            ]))
            ->handle()
            ->getData();

        return $this->json([
            "message" => "Successfully"
        ]);
    }
}
