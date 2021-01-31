<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\Entity\Project;
use Src\Entity\Status;
use Src\Entity\StatusGroup;
use Src\Entity\User;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\NotFoundException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Repository\OrganizationRepository;
use Src\Repository\ProjectRepository;
use Src\Repository\StatusGroupRepository;
use Src\Repository\StatusRepository;
use Src\Repository\UserRepository;
use Src\Validator\PropertyValidator\Constraints\ProjectScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class ProjectController
 *
 * @package Src\Controller\App
 * @Route("/projects")
 */
class ProjectController extends AbstractController
{
		/**
		 * @Route(methods={"GET"})
		 * @param Request $request
		 * @param ProjectRepository $projectRepository
		 * @param NormalizerInterface $normalizer
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 */
		public function findProjects(Request $request, ProjectRepository $projectRepository, NormalizerInterface $normalizer): JsonResponse
		{
				$currentUser = $this->getUser();
				$currentUserRole = $currentUser->getRole();

				if ($currentUserRole->isAdmin()) {
						$projects = $projectRepository->findProjects(
							$request->get("q", ""),
							$request->get("organization_id", 0),
							$request->get("offset", 0),
							$request->get("count", 100),
						);
						$attributes = [
							"id",
							"name",
							"owner" => ["id", "firstName", "lastName", "middleName"],
							"organization" => ["id", "name"],
							"comment",
							"createdAt"
						];
				} else if ($currentUserRole->isLeaderCC()) {
						$projects = $projectRepository->findProjects(
							$request->get("q", ""),
							$currentUser->getOrganization()->getId(),
							$request->get("offset", 0),
							$request->get("count", 100),
						);
						$attributes = [
							"id",
							"name",
							"owner" => ["id", "firstName", "lastName", "middleName"],
							"comment",
							"createdAt"
						];
				} else if ($currentUserRole->isTeamLeader()) {
						$projects = $projectRepository->findProjects(
							$request->get("q", ""),
							$currentUser->getOrganization()->getId(),
							$request->get("offset", 0),
							$request->get("count", 100),
						);
						$attributes = [
							"id",
							"name",
							"owner" => ["id", "firstName", "lastName", "middleName"],
							"comment",
							"createdAt"
						];
				} else {
						$projects = $projectRepository->findByUserId(
							$currentUser->getId(),
							$request->get("offset", 0),
							$request->get("count", 100),
						);
						$attributes = [
							"id",
							"name",
							"comment",
							"createdAt"
						];
				}

				$projectsNormalized = $normalizer->normalize($projects->getData(), "json", [
						// Each role has its own set of attributes
					AbstractNormalizer::ATTRIBUTES => $attributes,
					AbstractNormalizer::CALLBACKS => [
						"createdAt" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						}
					]
				]);

				return $this->json([
					"meta" => [
						"type" => "array",
						"count" => $projects->getCount()
					],
					"data" => $projectsNormalized
				]);
		}


		/**
		 * @Route(
		 *     path="/{project_id}",
		 *     requirements={"project_id": "\d+"},
		 *     methods={"GET"}
		 * )
		 * @param int $project_id
		 * @param Request $request
		 * @param ProjectRepository $projectRepository
		 * @param NormalizerInterface $normalizer
		 * @param TranslatorInterface $translator
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 * @throws NotFoundException
		 */
		public function getById(
			int $project_id,
			Request $request,
			ProjectRepository $projectRepository,
			NormalizerInterface $normalizer,
			TranslatorInterface $translator
		): JsonResponse
		{
				$project = $projectRepository->find($project_id);

				if (!$project instanceof Project) {
						throw new NotFoundException($translator->trans("The project was not found.", [], null, $request->getLocale()));
				}

				// Базовый набор атрибутов
				$attributes = [
					"id",
					"name",
					"comment",
					"members" => [
						"id",
						"firstName",
						"lastName",
						"middleName"
					],
					"statuses" => [
						"id",
						"name",
						"action"
					],
					"createdAt"
				];

				$role = $this->getUser()->getRole();
				if ($role->isAdmin()) {
						$attributes["organization"] = [
							"id",
							"name"
						];
				}

				$projectNormalized = $normalizer->normalize($project, "json", [
						// Each role has its own set of attributes
					AbstractNormalizer::ATTRIBUTES => $attributes,
					AbstractNormalizer::CALLBACKS => [
						"statuses" => function ($group) {
								/** @var ArrayCollection $group */
								return $group->map(function ($group) {
										/** @var StatusGroup $group */
										return [
											"id" => $group->getId(),
											"name" => $group->getName(),
											"color" => $group->getColor(),
											"children" => $group->getStatuses(),
										];
								});
						},

						"createdAt" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						}
					]
				]);

				return $this->json($projectNormalized);
		}


		/**
		 * Get current user's project
		 *
		 * @Route(
		 *     path="/current",
		 *     methods={"GET"}
		 * )
		 * @param Request $request
		 * @param User $user
		 * @param NormalizerInterface $normalizer
		 * @param TranslatorInterface $translator
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 * @throws NotFoundException
		 */
		public function myProject(
			Request $request,
			User $user,
			NormalizerInterface $normalizer,
			TranslatorInterface $translator
		)
		{
				$project = $user->getProject();

				if (!$project instanceof Project) {
						throw new NotFoundException($translator->trans("The project was not found.", [], null, $request->getLocale()));
				}

				$projectNormalized = $normalizer->normalize($project, "json", [
						// Each role has its own set of attributes
					AbstractNormalizer::ATTRIBUTES => [
						"id",
						"name",
						"comment",
						"members" => [
							"id",
							"firstName",
							"lastName",
							"middleName"
						],
						"statuses" => [
							"id",
							"name"
						],
						"createdAt"
					],
					AbstractNormalizer::CALLBACKS => [
						"statuses" => function ($group) {
								/** @var ArrayCollection $group */
								return $group->map(function ($group) {
										/** @var StatusGroup $group */
										return [
											"id" => $group->getId(),
											"name" => $group->getName(),
											"color" => $group->getColor(),
											"items" => $group->getStatuses(),
										];
								});
						},

						"createdAt" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						}
					]
				]);

				return $this->json($projectNormalized);
		}


		/**
		 * @Route(methods={"POST"})
		 * @param Request $request
		 * @param OrganizationRepository $organizationRepository
		 * @param UserRepository $userRepository
		 * @param PropertyValidator $propertyValidator
		 * @param EntityManagerInterface $entityManager
		 *
		 * @return Response
		 * @throws BadRequestException
		 * @throws UnprocessableEntity
		 */
		public function post(
			Request $request,
			OrganizationRepository $organizationRepository,
			UserRepository $userRepository,
			PropertyValidator $propertyValidator,
			EntityManagerInterface $entityManager
		)
		{
				$propertyValidator->validate($request->request->all(), ProjectScheme::class, null, true);

				$project = new Project();
				$project->setName($request->get("name"));

				// Только администратор может проекту, установить произвольную организацию.
				if ($this->getUser()->getRole()->isAdmin()) {
						$project->setOrganization($organizationRepository->find($request->get("organization_id", 0)));
				} else {
						$project->setOrganization($this->getUser()->getOrganization());
				}

				// Участники проекта
				$members = new ArrayCollection();
				foreach ($request->get("members", []) as $member) {
						$user = $userRepository->find($member);
						$members->add($user);
				}
				$project->setMembers($members);

				// Статусы проекта
				$statuses = new ArrayCollection();
				foreach ($request->get("statuses", []) as $item) {
						$statusGroup = new StatusGroup();
						$statusGroup->setName($item["name"]);
						$statusGroup->setColor($item["color"]);
						$statusGroup->setProject($project);
						$statusGroup->setOrganization($project->getOrganization());

						foreach ($item["children"] as $child) {
								$status = new Status();
								$status->setName($child);
								$status->setGroup($statusGroup);
								$status->setOrganization($project->getOrganization());

								$entityManager->persist($status);

								$statusGroup->getStatuses()->add($status);
						}

						$entityManager->persist($statusGroup);

						$statuses->add($statusGroup);
				}
				$project->setStatuses($statuses);

				$propertyValidator->validateEntity($project, null, null, true);

				$entityManager->persist($project);
				$entityManager->flush();

				return new Response("", Response::HTTP_CREATED);
		}


		/**
		 * @Route(
		 *     path="/{project_id}",
		 *     methods={"PUT"}
		 *     )
		 * @param int $project_id
		 * @param Request $request
		 * @param UserRepository $userRepository
		 * @param ProjectRepository $projectRepository
		 * @param StatusRepository $statusRepository
		 * @param StatusGroupRepository $statusGroupRepository
		 * @param PropertyValidator $propertyValidator
		 * @param EntityManagerInterface $entityManager
		 *
		 * @return Response
		 * @throws BadRequestException
		 */
		public function put(
			int $project_id,
			Request $request,
			UserRepository $userRepository,
			ProjectRepository $projectRepository,
			StatusRepository $statusRepository,
			StatusGroupRepository $statusGroupRepository,
			PropertyValidator $propertyValidator,
			EntityManagerInterface $entityManager
		): Response
		{
				$propertyValidator->validate($request->request->all(), ProjectScheme::class, null, true, "put");

				$project = $projectRepository->find($project_id);
				$project->setName($request->get("name"));

				$newMembers = new ArrayCollection();
				foreach ($request->get("members", []) as $member_id) {
						$user = $userRepository->find($member_id);
						$newMembers->add($user);
				}

				$project->setMembers($newMembers);

				// Статусы проекта
				$oldStatusesGroup = $project->getStatuses();
				$newStatusesGroup = new ArrayCollection();
				foreach ($request->get("statuses", []) as $item) {

						// Если число, значит статус должен быть в базе
						$isNewStatusGroup = false;
						$statusGroup = null;
						if (is_numeric($item["id"])) {
								$statusGroup = $statusGroupRepository->find($item["id"]);
						}

						if (is_null($statusGroup)) {
								$statusGroup = new StatusGroup();
								$isNewStatusGroup = true;
						}

						// Добавляем в новую коллекцию
						if ($oldStatusesGroup->contains($statusGroup)) {
								$newStatusesGroup->add($statusGroup);
						}

						// Вношу изменения или задаю новые данные
						$statusGroup->setName($item["name"]);
						$statusGroup->setColor($item["color"]);
						$statusGroup->setProject($project);
						$statusGroup->setOrganization($project->getOrganization());

						// Есть дочки
						$oldStatuses = $statusGroup->getStatuses();
						$newStatuses = new ArrayCollection();
						foreach ($item["children"] as $child) {
								$isNew = false;
								$status = null;
								if (is_numeric($child["id"])) {
										$status = $statusRepository->find($child["id"]);
								}

								if (!$status instanceof Status) {
										$status = new Status();
										$isNew = true;
								}

								// Вношу изменения или задаю новые данные
								$status->setName($child["name"]);
								$status->setGroup($statusGroup);

								if ($isNew) {
										$entityManager->persist($status);
								}

								$newStatuses->add($status);
						}

						// Удаляю старых дочек
						$oldStatuses->forAll(function ($index, $entity) use ($entityManager, $newStatuses) {
								if (!$newStatuses->contains($entity)) {
										$entityManager->remove($entity);
								}
								return true;
						});

						// Сохранять если новый объект
						if ($isNewStatusGroup) {
								$entityManager->persist($statusGroup);
								$newStatusesGroup->add($statusGroup);
						}
				}

				// Удаляю старые группы
				$oldStatusesGroup->forAll(function ($index, $entity) use ($entityManager, $newStatusesGroup) {
						if (!$newStatusesGroup->contains($entity)) {
								$entityManager->remove($entity);
						}
						return true;
				});

				$project->setStatuses($newStatusesGroup);

				$entityManager->flush();

				return new Response("", Response::HTTP_NO_CONTENT);
		}


		/**
		 * @Route(
		 *     path="/{project_id}",
		 *     methods={"DELETE"}
		 *     )
		 * @param int $project_id
		 * @param ProjectRepository $projectRepository
		 * @param EntityManagerInterface $entityManager
		 *
		 * @return Response
		 */
		public function delete(
			int $project_id,
			ProjectRepository $projectRepository,
			EntityManagerInterface $entityManager
		): Response
		{
				$project = $projectRepository->find($project_id);
				$entityManager->remove($project);
				$entityManager->flush();
				return new Response("", Response::HTTP_NO_CONTENT);
		}
}
