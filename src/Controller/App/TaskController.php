<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Src\DBAL\TaskType;
use Src\Entity\Contact;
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
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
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
			NormalizerInterface $normalizer,
			User $currentUser,
			UserRole $currentUserRole
		)
		{
				if ($currentUserRole->isOperator()) {
						if ($request->query->has("contact_id")) {
								$tasks = $taskRepository->findByUserIdAndContactId(
									$currentUser->getId(),
									$request->get("contact_id"),
									$request->get("offset", 0),
									$request->get("count", 100)
								);
						} else {
								$tasks = $taskRepository->findByUserId(
									$currentUser->getId(),
									$request->get("offset", 0),
									$request->get("count", 100)
								);
						}
				} else {
						$tasks = $taskRepository->findByUserId(
							$request->get("user_id", 0),
							$request->get("offset", 0),
							$request->get("count", 100)
						);
				}

				$tasksCount = $taskRepository->getLastQueryCount();

				$contactsNormalized = $normalizer->normalize($tasks, "json", [
					AbstractNormalizer::ATTRIBUTES => [
						"id",
						"type",
						"plannedFor",
						"description",
						"done",
						"contact" => [
							"id",
							"firstName",
							"lastName",
							"middleName",
							"city",
							"defaultPhone" => ["id", "value", "label", "countryCode", "countryCallingCode"],
							"createdAt",
						],
						"user" => ["id", "firstName", "lastName", "middleName"],
						"author" => ["id", "firstName", "lastName", "middleName"],
						"createdAt"
					],
					AbstractNormalizer::CALLBACKS => [
						"createdAt" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},
						"plannedFor" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						}
					]
				]);

				return $this->json([
					"count" => $tasksCount,
					"items" => $contactsNormalized
				]);
		}

		/**
		 * @Route(
		 *     methods={"POST"}
		 * )
		 * @param Request $request
		 * @param User $currentUser
		 * @param UserRole $currentUserRole
		 * @param UserRepository $userRepository
		 * @param ContactRepository $contactRepository
		 * @param EntityManagerInterface $entityManager
		 * @param ValidatorInterface $validator
		 * @param TranslatorInterface $translator
		 *
		 * @return Response
		 * @throws BadRequestException
		 * @throws UnprocessableEntity
		 */
		public function postTasks(
			Request $request,
			User $currentUser,
			UserRole $currentUserRole,
			UserRepository $userRepository,
			ContactRepository $contactRepository,
			EntityManagerInterface $entityManager,
			ValidatorInterface $validator,
			TranslatorInterface $translator
		)
		{
				$dateTime = new DateTime();
				$dateTime->setTimestamp($request->get("planned_for"));

				$task = new Task();
				$task->setPlannedFor($dateTime);
				$task->setDescription($request->get("description"));
				$task->setType($request->get("type", "other"));

				if ($currentUserRole->isOperator()) {
						$task->setUser($currentUser);
				} else {
						$task->setUser($userRepository->find($request->get("user_id", 0)));
				}

				if ($task->getType() === TaskType::CALL) {
						if (!$request->request->has("contact_id")) {
								throw new BadRequestException($translator->trans("The request must contain required parameters: params", ["params" => "contact_id"], null, $request->getLocale()));
						}
						$contact = $contactRepository->find($request->get("contact_id"));
						if (!$contact instanceof Contact) {
								throw new UnprocessableEntity($translator->trans("The server understood the request, but it turned out that the user did not belong to any organization.", [], null, $request->getLocale()), "organization_not_assigned");
						}
						$task->setContact($contactRepository->find($request->get("contact_id", 0)));
				}

				$task->setAuthor($currentUser);
				$task->setOrganization($currentUser->getOrganization());

				$errors = $validator->validate($task);

				if (count($errors) > 0) {
						$errorsString = (string)$errors;
						throw new BadRequestException($errorsString);
				}

				$entityManager->persist($task);
				$entityManager->flush();

				return new Response("", Response::HTTP_CREATED);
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
		public function doneTasks(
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

				if ($currentUserRole->isOperator()) {
						if ($task->getUser()->getId() !== $currentUser->getId()) {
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
		public function notDoneTasks(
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

				if ($currentUserRole->isOperator()) {
						if ($task->getUser()->getId() !== $currentUser->getId()) {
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
