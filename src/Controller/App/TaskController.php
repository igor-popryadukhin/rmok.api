<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\DBAL\RoleUseType;
use Src\DBAL\TaskStateType;
use Src\DBAL\TaskType;
use Src\Entity\Contact;
use Src\Entity\Project;
use Src\Entity\Task;
use Src\Entity\User;
use Src\Entity\UserRole;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ForbiddenException;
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
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class TaskController
 *
 * @package Src\Controller\App
 * @Route("/tasks")
 */
class TaskController extends AbstractController
{
		/**
		 * @Route(
		 *     methods={"GET"}
		 * )
		 * @param Request             $request
		 * @param TaskRepository      $taskRepository
		 * @param NormalizerInterface $normalizer
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 */
		public function getTasks(
			Request $request,
			TaskRepository $taskRepository,
			NormalizerInterface $normalizer
		): JsonResponse
		{
				$state = $request->get("state", "pending"); // Состояние задачи
				$performer_id = $request->get("performer_id", 0);
				$project_id = $request->get("project_id", 0);

				if ($this->getUser()->getRole()->getUse() === RoleUseType::FOR_CALLS) {
						$performer_id = $this->getUser()->getId();

						if ($this->getUser()->getProject() instanceof Project) {
								$project_id = $this->getUser()->getProject()->getId();
						}
				}

				$options = [];

				if ($request->query->has("sort")) {
						if ($request->get("sort") == "created_asc") {
								$options["order_by"] = [
									"created_at" => "ASC"
								];
						} else if ($request->get("sort") == "created_desc") {
								$options["order_by"] = [
									"created_at" => "DESC"
								];
						}

				} else {
						$options["order_by"] = [
							"planned_for" => "DESC"
						];
				}

				$tasks = $taskRepository->findTasks(
					$performer_id,
					$request->get("contact_id", 0),
					$project_id,
					$state,
					$request->get("q", ""),
					$request->get("offset", 0),
					$request->get("count", 100),
					$options
				);

				$tasksNormalized = $normalizer->normalize($tasks->getData(), null, [
					"contact" => [
						"last_status"
					], "author", "performer"
				]);


				return $this->json([
					"meta" => [
						"type" => "array",
						"count" => $tasks->getCount(),
					],
					"data" => $tasksNormalized
				]);
		}

		/**
		 * @Route(
		 *     path="/count",
		 *     methods={"GET"}
		 * )
		 * @param Request        $request
		 * @param TaskRepository $taskRepository
		 *
		 * @return JsonResponse
		 */
		public function getTasksCount(
			Request $request,
			TaskRepository $taskRepository
		): JsonResponse
		{

				$performer_id = $request->get("performer_id", 0);
				$project_id = $request->get("project_id", 0);

				if ($this->getUser()->getRole()->getUse() === RoleUseType::FOR_CALLS) {
						$performer_id = $this->getUser()->getId();

						if ($this->getUser()->getProject() instanceof Project) {
								$project_id = $this->getUser()->getProject()->getId();
						}
				}

				$calculatedResult = $taskRepository->calcCount(
					$performer_id,
					$request->get("contact_id", 0),
					$project_id
				);

				foreach (TaskStateType::toArray() as $item_1) {
						$found = false;
						foreach ($calculatedResult as $item_2) {
								if ($item_2["state"] == $item_1) {
										$found = true;
										break;
								}
						}

						if (!$found) {
								$calculatedResult[] = [
									"state" => $item_1,
									"total" => 0
								];
						}
				}

				$calculatedResultNormalized = [];
				$total = 0;
				foreach ($calculatedResult as $item) {
						$total = $total + (integer)$item["total"];
						$calculatedResultNormalized[$item["state"] . "_count"] = (integer)$item["total"];
				}

				return $this->json(array_merge([
					"total_count" => $total
				], $calculatedResultNormalized));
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
		 * @param string $tasks_ids
		 * @param TaskRepository $taskRepository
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

				return new Response("", Response::HTTP_NO_CONTENT);
		}

		/**
		 * @Route(
		 *     path="/{tasks_id}",
		 *     methods={"PATCH"}
		 * )
		 * @param int $tasks_id
		 * @param Request $request
		 * @param TaskRepository $taskRepository
		 * @param UserRepository $userRepository
		 * @param EntityManagerInterface $entityManager
		 * @param PropertyValidator $propertyValidator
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

						$task->setPerformer($performer);
				}

				$entityManager->flush();

				return new Response("", Response::HTTP_NO_CONTENT);
		}

		/**
		 * @Route(
		 *     methods={"POST"}
		 * )
		 * @param Request $request
		 * @param User $currentUser
		 * @param UserRepository $userRepository
		 * @param ContactRepository $contactRepository
		 * @param EntityManagerInterface $entityManager
		 * @param PropertyValidator $validator
		 * @param TranslatorInterface $translator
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

						$task->setPerformer($performer);
				} else {
						$task->setPerformer($this->getUser());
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
				}

				$task->setProject($this->getUser()->getProject());
				$task->setAuthor($this->getUser());
				$task->setOrganization($this->getUser()->getOrganization());

				$errors = $validator->validateEntity($task);

				if (count($errors) > 0) {
						$errorsString = (string)$errors;
						throw new BadRequestException($errorsString);
				}

				$entityManager->persist($task);
				$entityManager->flush();

				return $this->json([
					"id" => $task->getId()
				], Response::HTTP_CREATED);
		}

		/**
		 * @Route(
		 *     path="/{task_id}/{state}",
		 *     methods={"GET"}
		 * )
		 * @param int                    $task_id
		 * @param string                 $state
		 * @param TaskRepository         $taskRepository
		 * @param EntityManagerInterface $entityManager
		 *
		 * @return Response
		 * @throws NotFoundException
		 */
		public function setState(
			int $task_id,
			string $state,
			TaskRepository $taskRepository,
			EntityManagerInterface $entityManager
		)
		{
				$task = $taskRepository->find($task_id);

				if (!$task instanceof Task) {
						throw new NotFoundException("Task not found.", "task_not_found");
				}

				$task->setState($state);

				$entityManager->flush();
				return new Response("", Response::HTTP_NO_CONTENT);
		}
}
