<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Src\DBAL\LogActionType;
use Src\DBAL\TaskType;
use Src\Entity\Contact;
use Src\Entity\Task;
use Src\Entity\User;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\NotFoundException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Repository\ContactRepository;
use Src\Repository\TaskRepository;
use Src\Repository\UserRepository;
use Src\Validator\PropertyValidator\Constraints\TaskScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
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
     * Список задач
     *
     * @Route(
     *     methods={"GET"}
     * )
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return JsonResponse
     * @throws BadRequestException
     */
    public function getTasks(
        Request    $request,
        CommandBus $commandBus
    ): JsonResponse
    {
        return $commandBus->get("TaskGet")->handle(new Input($request->query->all()));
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
     * @throws BadRequestException
     */
    public function taskPendingCount(
        CommandBus $commandBus
    ): JsonResponse
    {
        return $commandBus->get("TaskPendingCount")->handle();
    }


    /**
     *
     * @Route(
     *     path="/count/calculate",
     *     methods={"POST"}
     * )
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return JsonResponse
     * @throws BadRequestException
     */
    public function taskCalculateCount(
        Request    $request,
        CommandBus $commandBus
    ): JsonResponse
    {
        return $commandBus->get("TaskCalculateCount")->handle(new Input($request->request->all()));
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

            if ($task instanceof Task) {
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
     * @Route(
     *     path="/{tasks_id}",
     *     methods={"PATCH"}
     * )
     * @param int                    $tasks_id
     * @param Request                $request
     * @param TaskRepository         $taskRepository
     * @param UserRepository         $userRepository
     * @param EntityManagerInterface $entityManager
     * @param PropertyValidator      $propertyValidator
     *
     * @return Response
     * @throws BadRequestException
     * @throws NotFoundException
     * @throws UnprocessableEntity
     */
    public function edit(
        int $tasks_id,
        Request $request,
        TaskRepository $taskRepository,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        PropertyValidator $propertyValidator
    ): Response
    {
        $propertyValidator->validate($request->request->all(), TaskScheme::class);

        $task = $taskRepository->find($tasks_id);

        if (!$task instanceof Task) {
            throw new NotFoundException("Task not found");
        }

        $plannedFor = new DateTime();
        $plannedFor->setTimestamp($request->get("planned_for"));

        $task->setPlannedFor($plannedFor);
        $task->setDescription($request->get("description", $task->getDescription()));
        $task->setType($request->get("type", $task->getType()));
        $task->setUpdatedAt(new DateTime());

        if ($request->request->has("performer_id")) {
            $performer = $userRepository->find($request->get("performer_id"));

            if (!$performer instanceof User) {
                throw new NotFoundException("Performer not found", "performer_not_found");
            }

            $task->setOwner($performer);
        }

        $entityManager->flush();

        $this->logInfo(LogActionType::TASK_EDIT, [
            "id" => $tasks_id
        ]);

        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * @Route(
     *     methods={"POST"}
     * )
     * @param Request                $request
     * @param UserRepository         $userRepository
     * @param ContactRepository      $contactRepository
     * @param EntityManagerInterface $entityManager
     * @param PropertyValidator      $validator
     *
     * @return Response
     * @throws BadRequestException
     * @throws NotFoundException
     * @throws UnprocessableEntity
     */
    public function create(
        Request $request,
        UserRepository $userRepository,
        ContactRepository $contactRepository,
        EntityManagerInterface $entityManager,
        PropertyValidator $validator
    ): Response
    {
        $validator->validate($request->request->all(), TaskScheme::class);
        $dateTime = new DateTime();
        $dateTime->setTimestamp($request->get("planned_for"));

        $task = new Task();
        $task->setPlannedFor($dateTime);
        $task->setDescription($request->get("description"));
        $task->setType($request->get("type", "other"));
        $task->setState("pending");

        // Если не передать performer_id то задача будет создана для текущего пользователя
        if ($request->request->has("performer_id")) {
            $performer = $userRepository->find($request->get("performer_id"));

            if (!$performer instanceof User) {
                throw new NotFoundException("Performer not found", "performer_not_found");
            }

            $task->setOwner($performer);
        } else {
            $task->setOwner($this->getUser());
        }

        // Проверяю, могу я устанавливать исполнителя.
        // $this->denyAccessUnlessGranted(TaskVoter::SET_RESPONSIBLE, $task, "Вам запрещено устанавливать исполнителя!");

        if ($task->getType() === TaskType::CALL) {
            if (!$request->request->has("contact_id")) {
                throw new BadRequestException("The request must contain required parameters");
            }
            $contact = $contactRepository->find($request->get("contact_id"));
            if (!$contact instanceof Contact) {
                throw new UnprocessableEntity("The current user does not belong to any organization", "organization_not_assigned");
            }
            $task->setContact($contact);
            $task->setProject($contact->getProject());
        }

        $task->setAuthor($this->getUser());
        $task->setOrganization($this->getUser()->getOrganization());

        $errors = $validator->validateEntity($task);

        if (count($errors) > 0) {
            $errorsString = (string)$errors;
            throw new BadRequestException($errorsString);
        }

        $entityManager->persist($task);
        $entityManager->flush();

        $this->logInfo(LogActionType::TASK_CREATE, [
            "id" => $task->getId()
        ]);

        return $this->json([
            "id" => $task->getId()
        ], Response::HTTP_CREATED);
    }

    /**
     * @Route(
     *     path="/{task_id}/{state}",
     *     methods={"GET"}
     * )
     * @param int        $task_id
     * @param string     $state
     * @param CommandBus $commandBus
     *
     * @return Response
     * @throws BadRequestException
     */
    public function setState(
        int        $task_id,
        string     $state,
        CommandBus $commandBus
    ): Response
    {
        return $commandBus->get("TaskSetState")
            ->handle(new Input([
                "task_id" => $task_id,
                "state" => $state,
            ]));
    }
}
