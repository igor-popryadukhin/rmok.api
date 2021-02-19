<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\DBAL\RoleUseType;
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
use Src\Security\Voter\TaskVoter;
use Src\Validator\PropertyValidator\Constraints\TaskScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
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
		 * @param Request $request
		 * @param TaskRepository $taskRepository
		 * @param NormalizerInterface $normalizer
		 * @param User $currentUser
		 * @param UserRole $currentUserRole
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
				$performer_id = 0;
				$project_id = 0;
				if ($this->getUser()->getRole()->getUse() === RoleUseType::FOR_CALLS) {
						$performer_id = $this->getUser()->getId();

						if ($this->getUser()->getProject() instanceof Project) {
								$project_id = $this->getUser()->getProject()->getId();
						}
				}

				$tasks = $taskRepository->findTasks(
					$request->get("performer_id", $performer_id),
					$request->get("contact_id", 0),
					$request->get("project_id", $project_id),
					$request->get("offset", 0),
					$request->get("count", 100)
				);

				$tasksNormalized = $normalizer->normalize($tasks->getData(), null, [
					"contact", "author", "performer"
				]);

				return $this->json([
					"meta" => [
						"type" => "array",
						"count" => $tasks->getCount(),
						"overdue_tasks" => 0 // todo: просроченные задачи
					],
					"data" => $tasksNormalized
				]);
		}

		/**
		 * @Route(
		 *     path="/{task_id}",
		 *     methods={"GET"}
		 * )
		 * @param int $task_id
		 * @param Request $request
		 * @param TaskRepository $taskRepository
		 * @param NormalizerInterface $normalizer
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 */
		public function getTaskById(
			int $task_id,
			Request $request,
			TaskRepository $taskRepository,
			NormalizerInterface $normalizer
		): JsonResponse
		{
				$task = $taskRepository->find($task_id);

				$tasksNormalized = $normalizer->normalize($task);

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

						if ($performer->getIsLocked()) {
								throw new UnprocessableEntity("Performer not found", "performer_is_locked");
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
			User $currentUser,
			UserRepository $userRepository,
			ContactRepository $contactRepository,
			EntityManagerInterface $entityManager,
			PropertyValidator $validator,
			TranslatorInterface $translator
		): Response
		{
				$validator->validate($request->request->all(), TaskScheme::class);
				$dateTime = new DateTime();
				$dateTime->setTimestamp($request->get("planned_for"));

				$task = new Task();
				$task->setPlannedFor($dateTime);
				$task->setDescription($request->get("description"));
				$task->setType($request->get("type", "other"));

				// Если не передать performer_id то задача будет создана для текущего пользователя
				if ($request->request->has("performer_id")) {
						$performer = $userRepository->find($request->get("performer_id"));

						if (!$performer instanceof User) {
								throw new NotFoundException("Performer not found", "performer_not_found");
						}

						if ($performer->getIsLocked()) {
								throw new UnprocessableEntity("Performer is locked", "performer_is_locked");
						}

						$task->setPerformer($performer);
				} else {
						$task->setPerformer($this->getUser());
				}

				// Проверяю, могу я устанавливать исполнителя.
				// $this->denyAccessUnlessGranted(TaskVoter::SET_RESPONSIBLE, $task, "Вам запрещено устанавливать исполнителя!");

				if ($task->getType() === TaskType::CALL) {
						if (!$request->request->has("contact_id")) {
								throw new BadRequestException($translator->trans("The request must contain required parameters: params", ["params" => "contact_id"], null, $request->getLocale()));
						}
						$contact = $contactRepository->find($request->get("contact_id"));
						if (!$contact instanceof Contact) {
								throw new UnprocessableEntity($translator->trans("The current user does not belong to any organization", [], null, $request->getLocale()), "organization_not_assigned");
						}
						$task->setContact($contact);
				}

				$task->setProject($currentUser->getProject());
				$task->setAuthor($currentUser);
				$task->setOrganization($currentUser->getOrganization());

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
		 *     path="/{task_id}/done",
		 *     methods={"GET"}
		 * )
		 * @param int $task_id
		 * @param Request $request
		 * @param User $currentUser
		 * @param UserRole $currentUserRole
		 * @param TaskRepository $taskRepository
		 * @param EntityManagerInterface $entityManager
		 * @param TranslatorInterface $translator
		 *
		 * @return Response
		 * @throws ForbiddenException
		 * @throws NotFoundException
		 */
		public function done(
			int $task_id,
			Request $request,
			User $currentUser,
			UserRole $currentUserRole,
			TaskRepository $taskRepository,
			EntityManagerInterface $entityManager,
			TranslatorInterface $translator
		)
		{
				$task = $taskRepository->find($task_id);

				if (!$task instanceof Task) {
						throw new NotFoundException($translator->trans("Task not found.", [], null, $request->getLocale()), "task_not_found");
				}

				if ($currentUserRole->getUse() === RoleUseType::FOR_CALLS) {
						if ($task->getPerformer()->getId() !== $currentUser->getId()) {
								throw new ForbiddenException($translator->trans("Access denied!", [], null, $request->getLocale()));
						}
						$task->setDone(true);
				} else {
						$task->setDone(true);
				}

				$entityManager->flush();

				return new Response("", Response::HTTP_NO_CONTENT);
		}

		/**
		 * @Route(
		 *     path="/{task_id}/not-done",
		 *     methods={"GET"}
		 * )
		 * @param int $task_id
		 * @param Request $request
		 * @param User $currentUser
		 * @param UserRole $currentUserRole
		 * @param TaskRepository $taskRepository
		 * @param EntityManagerInterface $entityManager
		 * @param TranslatorInterface $translator
		 *
		 * @return Response
		 * @throws ForbiddenException
		 * @throws NotFoundException
		 */
		public function notDone(
			int $task_id,
			Request $request,
			User $currentUser,
			UserRole $currentUserRole,
			TaskRepository $taskRepository,
			EntityManagerInterface $entityManager,
			TranslatorInterface $translator
		)
		{
				$task = $taskRepository->find($task_id);

				if (!$task instanceof Task) {
						throw new NotFoundException($translator->trans("Task not found.", [], null, $request->getLocale()), "task_not_found");
				}

				if ($currentUserRole->getUse() === RoleUseType::FOR_CALLS) {
						if ($task->getPerformer()->getId() !== $currentUser->getId()) {
								throw new ForbiddenException($translator->trans("Access denied!", [], null, $request->getLocale()));
						}
						$task->setDone(false);
				} else {
						$task->setDone(false);
				}

				$entityManager->flush();

				return new Response("", Response::HTTP_NO_CONTENT);
		}
}
