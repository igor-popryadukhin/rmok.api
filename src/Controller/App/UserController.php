<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Src\Classes\AbstractController;
use Src\DBAL\RoleType;
use Src\DBAL\UserStatusType;
use Src\Entity\Organization;
use Src\Entity\Project;
use Src\Entity\User;
use Src\Entity\UserGroup;
use Src\Entity\UserPBXConfig;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ForbiddenException;
use Src\Exception\Http\NotFoundException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Normalizer\UserContextScheme;
use Src\Repository\ContactRepository;
use Src\Repository\OrganizationRepository;
use Src\Repository\ProjectRepository;
use Src\Repository\UserGroupRepository;
use Src\Repository\UserRepository;
use Src\Repository\UserRoleRepository;
use Src\Security\Voter\UserVoter;
use Src\Validator\PropertyValidator\Constraints\UserScheme;
use Src\Validator\PropertyValidator\Constraints\UserSearchScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class UserController
 *
 * @package Src\Controller\App
 * @Route("/users")
 */
class UserController extends AbstractController
{
		/**
		 * @Route(methods={"GET"})
		 * @param Request $request
		 * @param UserRepository $userRepository
		 * @param NormalizerInterface $normalizer
		 * @param PropertyValidator $propertyValidator
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 * @throws BadRequestException
		 */
		public function getUsers(
			Request $request,
			UserRepository $userRepository,
			NormalizerInterface $normalizer,
			PropertyValidator $propertyValidator
		): JsonResponse
		{
				$propertyValidator->validate($request->query->all(), UserSearchScheme::class);

				$currentUser = $this->getUser();

				$userGroupId = 0;
				if ($currentUser->getGroup() instanceof UserGroup) {
						$userGroupId = $currentUser->getGroup()->getId();
				}

				if ($currentUser->getRole()->isLeaderCC()) {
						$users = $userRepository->findUsers(
							$request->get("q", ""),
							RoleType::strToArray($request->get("roles", "")),
							$request->get("group_id", 0),
							$currentUser->getOrganization()->getId(),
							$request->get("project_id", 0),
							$request->get("offset", 0),
							$request->get("count", 100)
						);
				} else if ($currentUser->getRole()->isTeamLeader()) {
						$users = $userRepository->findUsersByGroupId(
							$userGroupId,
							$request->get("q", ""),
							$request->get("project_id", 0),
							$request->get("offset", 0),
							$request->get("count", 100)
						);
				} else {
						$users = $userRepository->findUsers(
							$request->get("q", ""),
							RoleType::strToArray($request->get("roles", "")),
							$request->get("group_id", 0),
							$request->get("organization_id", 0),
							$request->get("project_id", 0),
							$request->get("offset", 0),
							$request->get("count", 100)
						);
				}

				$context = new UserContextScheme($this->getUser()->getRole());
				$usersNormalized = $normalizer->normalize($users->getData(), "json", $context->getContext());

				return $this->json([
					"meta" => [
						"type" => gettype($usersNormalized),
						"count" => $users->getCount()
					],
					"data" => $usersNormalized
				]);
		}


		/**
		 * Создать нового пользователя
		 *
		 * @Route(methods={"POST"})
		 * @param Request $request
		 * @param UserRoleRepository $userRoleRepository
		 * @param UserGroupRepository $userGroupRepository
		 * @param OrganizationRepository $organizationRepository
		 * @param EntityManagerInterface $entityManager
		 * @param PropertyValidator $propertyValidator
		 *
		 * @return Response
		 * @throws BadRequestException
		 * @throws UnprocessableEntity
		 * @throws ForbiddenException
		 */
		public function userCreate(
			Request $request,
			UserRoleRepository $userRoleRepository,
			UserGroupRepository $userGroupRepository,
			OrganizationRepository $organizationRepository,
			EntityManagerInterface $entityManager,
			PropertyValidator $propertyValidator
		): Response
		{
				/** @var User $currentUser */
				$currentUser = $this->getUser();

				if ($currentUser->getRole()->isOperator()) {
						throw new ForbiddenException("You are not authorized to perform this action.");
				}

				// Создавать администраторов может только администратор
				if (!$currentUser->getRole()->isAdmin() && $request->get("role") == RoleType::R_ADMIN) {
						throw new ForbiddenException("You are not authorized to perform this action.");
				}

				$propertyValidator->validate($request->request->all(), UserScheme::class);

				$user = new User();
				$user->setLogin($request->get("login"));
				$user->setPassword(password_hash($request->get("password"), PASSWORD_BCRYPT));
				$user->setFirstName($request->get("first_name"));
				$user->setLastName($request->get("last_name"));
				$user->setMiddleName($request->get("middle_name"));
				$user->setEmail($request->get("email"));
				$user->setPhone($request->get("phone"));
				$user->setStatus(UserStatusType::DO_NOT_DISTURB);

				// Роли с расширенными правами, могут задавать только "администратор" и "руководитель колл-центра"
				if ($currentUser->getRole()->isAdmin() or $currentUser->getRole()->isLeaderCC()) {
						$user->setRole($userRoleRepository->find($request->get("role")));
				} else {
						$user->setRole($userRoleRepository->find(RoleType::R_OPERATOR));
				}

				if ($currentUser->getRole()->isTeamLeader()) {
						// Если руководитель группы
						if (!$currentUser->getGroup() instanceof UserGroup) {
								throw new UnprocessableEntity("The current user is not a member of any group");
						}
						$user->setGroup($userGroupRepository->find($currentUser->getGroup()->getId()));
				} else {
						$user->setGroup($userGroupRepository->find($request->get("group_id", 0)));
				}

				// Организация
				if ($currentUser->getRole()->isAdmin()) {
						$user->setOrganization($organizationRepository->find($request->get("organization_id", 0)));
				} else {
						if (!$currentUser->getOrganization() instanceof Organization) {
								throw new UnprocessableEntity("The current user does not belong to any organization", "organization_not_assigned");
						}
						$user->setOrganization($currentUser->getOrganization());
				}

				// PBX Config
				if ($request->request->has("pbx_config")) {
						$config = $request->get("pbx_config");

						$PBXConfig = new UserPBXConfig();
						$PBXConfig->setDisplayName($config["display_name"]);
						$PBXConfig->setLogin($config["login"]);
						$PBXConfig->setPassword($config["password"]);
						$PBXConfig->setServer($config["server"]);
						$PBXConfig->setPort($config["port"]);
						$PBXConfig->setUser($user);
						$user->setPbxConfig($PBXConfig);

						$propertyValidator->validateEntity($PBXConfig);
				}

				$propertyValidator->validateEntity($user, null, [
					"message" => "An error occured while creating a new record"
				]);

				$this->denyAccessUnlessGranted(UserVoter::CREATE, $user);

				$entityManager->persist($user);
				$entityManager->flush();

				return $this->json([
					"id" => $user->getId()
				]);
		}


		/**
		 * @Route(
		 *     path="/{id}",
		 *     requirements={"id": "\d+"},
		 *     methods={"PATCH"}
		 *     )
		 * @param int $id
		 * @param Request $request
		 * @param UserRepository $userRepository
		 * @param UserRoleRepository $userRoleRepository
		 * @param UserGroupRepository $userGroupRepository
		 * @param EntityManagerInterface $entityManager
		 * @param TranslatorInterface $translator
		 * @param PropertyValidator $propertyValidator
		 *
		 * @return Response
		 * @throws BadRequestException
		 * @throws NotFoundException
		 */
		public function userEdit(
			int $id,
			Request $request,
			UserRepository $userRepository,
			UserRoleRepository $userRoleRepository,
			UserGroupRepository $userGroupRepository,
			EntityManagerInterface $entityManager,
			TranslatorInterface $translator,
			PropertyValidator $propertyValidator
		): Response
		{
				$propertyValidator->validate($request->request->all(), UserScheme::class);

				$user = $userRepository->find($id);

				if (!$user instanceof User) {
						throw new NotFoundException($translator->trans("User not found."), "user_not_found");
				}

				$this->denyAccessUnlessGranted(UserVoter::EDIT, $user);

				$user->setLogin($request->get("login", $user->getLogin()));

				if ($request->request->has("password")) {
						$user->setPassword(password_hash($request->get("password"), PASSWORD_BCRYPT));
				}

				$user->setFirstName($request->get("first_name", $user->getFirstName()));
				$user->setLastName($request->get("last_name", $user->getLastName()));
				$user->setMiddleName($request->get("middle_name", $user->getMiddleName()));
				$user->setEmail($request->get("email", $user->getEmail()));
				$user->setPhone($request->get("phone", $user->getPhone()));

				if ($request->request->has("project_id")) {
						$this->denyAccessUnlessGranted(UserVoter::SET_PROJECT, $user);
						$user->setProject($entityManager->getRepository(Project::class)->find($request->get("project_id")));
				}

				if ($request->request->has("organization_id")) {
						$user->setOrganization($entityManager->getRepository(Organization::class)->find($request->get("organization_id")));
				}

				// Role
				if ($request->request->has("role")) {
						$role = $userRoleRepository->find($request->get("role"));
						$user->setRole($role);
				}

				// Group
				if ($request->request->has("group_id")) {
						$group = $userGroupRepository->find($request->get("group_id"));
						$user->setGroup($group);
				}

				// PBX Config
				if ($request->request->has("pbx_config")) {
						$config = $request->get("pbx_config");

						$PBXConfig = $user->getPbxConfig() ?? new UserPBXConfig();
						$PBXConfig->setDisplayName($config["display_name"]);
						$PBXConfig->setLogin($config["login"]);
						$PBXConfig->setPassword($config["password"]);
						$PBXConfig->setServer($config["server"]);
						$PBXConfig->setPort($config["port"]);
						$PBXConfig->setUser($user);

						$propertyValidator->validateEntity($PBXConfig, null, [
							"message" => "An error occurred while filling in the PBX parameters!"
						]);

						$user->setPbxConfig($PBXConfig);
				}

				$propertyValidator->validateEntity($user, null, [
					"message" => "Произошла ошибка, во время обновления данных пользователя."
				]);

				// Проверяем, а то вдруг изменили данные которые нельзя изменять ))
				$this->denyAccessUnlessGranted(UserVoter::EDIT, $user);

				$entityManager->flush();

				return new Response("", Response::HTTP_NO_CONTENT);
		}


		/**
		 * Удаление пользователя системы.
		 *
		 * @Route(
		 *     path="/{user_id}",
		 *     requirements={"user_id": "\d+"},
		 *     methods={"DELETE"}
		 *     )
		 * @param int $user_id
		 * @param Request $request
		 * @param UserRepository $userRepository
		 * @param ContactRepository $contactRepository
		 * @param EntityManagerInterface $entityManager
		 * @param PropertyValidator $validator
		 *
		 * @return Response
		 * @throws BadRequestException
		 * @throws NotFoundException
		 * @throws Exception
		 */
		public function delete(
			int $user_id,
			Request $request,
			UserRepository $userRepository,
			ContactRepository $contactRepository,
			EntityManagerInterface $entityManager,
			PropertyValidator $validator
		): Response
		{
				$validator->validate($request->request->all(), [
					"receiver_user_id" => [
						new Assert\Optional([
							"constraints" => [
								new Assert\Positive()
							]
						])
					]
				]);

				$targetUser = $userRepository->find($user_id);

				if (!$targetUser instanceof User) {
						throw new NotFoundException("User not found.", "user_not_found");
				}

				$this->denyAccessUnlessGranted(UserVoter::DELETE, $targetUser);

				try {
						$entityManager->getConnection()->beginTransaction();

						// Если есть кому передать контакты, передаём
						if ($request->request->has("receiver_user_id")) {
								$contactRepository->moveContacts($user_id, $request->get("receiver_user_id"));
						} else {
								// Физическое удаление контактов
								$targetUser->getContacts()->clear();
//								$entityManager->flush();
						}

						// Не удаляем!
						$targetUser->setIsLocked(true);
						$targetUser->setLockedAt(new DateTime());

						$entityManager->flush();
						$entityManager->commit();
				} catch (Exception $exception) {
						$entityManager->rollback();
						throw $exception;
				}

				return new Response("", Response::HTTP_NO_CONTENT);
		}



		/**
		 * @Route(
		 *     path="/{id}",
		 *     requirements={"id": "\d+"},
		 *     methods={"GET"}
		 *     )
		 * @param int $id
		 * @param UserRepository $userRepository
		 * @param NormalizerInterface $normalizer
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 * @throws NotFoundException
		 */
		public function getById(
			int $id,
			UserRepository $userRepository,
			NormalizerInterface $normalizer
		): JsonResponse
		{
				$user = $userRepository->find($id);

				if (!$user instanceof User) {
						throw new NotFoundException("User not found.", "user_not_found");
				}

				$this->denyAccessUnlessGranted(UserVoter::VIEW, $user);

				$userNormalized = $normalizer->normalize($user, "json", [
					AbstractNormalizer::ATTRIBUTES => [
						"id",
						"login",
						"email",
						"phone",
						"firstName",
						"lastName",
						"middleName",
						"organization" => [
							"id",
							"name",
							"site",
							"sphereActivity",
							"inn",
							"cpp",
							"tags" => [
								"id",
								"name"
							],
							"phones" => [
								"id",
								"countryCallingCode",
								"countryCode",
								"label",
								"value",
							],
							"emails" => [
								"id",
								"label",
								"value",
							],
							"responsible" => []
						],
						"project" => ["id", "name", "comment"],
						"role" => ["id", "name", "attributes",],
						"group" => [
							"id",
							"name",
							"teamLeader" => [
								"id",
								"firstName",
								"lastName",
								"middleName"
							],
						],
						"pbxConfig" => [
							"server",
							"port",
							"displayName",
							"login",
							"password"
						],
						"userpic",
						"status",
						"createdAt"
					],
					AbstractNormalizer::CALLBACKS => [
						"createdAt" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},

						"teamLeader" => function ($inner, $outer) {
								if ($outer instanceof UserGroup) {
										if ($inner instanceof User) {
												return [
													"id" => $inner->getId(),
													"firstName" => $inner->getFirstName(),
													"lastName" => $inner->getLastName(),
													"middleName" => $inner->getMiddleName()
												];
										}
								}
								return $inner;
						},

						"responsible" => function ($inner, $outer) {
								if ($outer instanceof Organization) {
										if ($inner instanceof User) {
												return [
													"id" => $inner->getId(),
													"login" => $inner->getLogin(),
													"email" => $inner->getEmail(),
													"phone" => $inner->getPhone(),
													"firstName" => $inner->getFirstName(),
													"lastName" => $inner->getLastName(),
													"middleName" => $inner->getMiddleName(),
													"userpic" => $inner->getUserpic(),
													"createdAt" => $inner->getCreatedAt()->getTimestamp(),
												];
										}
								}
								return $inner;
						}
					]
				]);
				return $this->json($userNormalized);
		}


		/**
		 * Установить проект пользователю
		 *
		 * @Route(
		 *     path="/{user_id}/projects/{project_id}",
		 *     requirements={"user_id": "\d+"},
		 *     requirements={"project_id": "\d+"},
		 *     methods={"GET", "PATCH"}
		 * )
		 * @param int $user_id
		 * @param int $project_id
		 * @param Request $request
		 * @param UserRepository $userRepository
		 * @param ProjectRepository $projectRepository
		 * @param EntityManagerInterface $manager
		 * @param TranslatorInterface $translator
		 *
		 * @return Response
		 * @throws NotFoundException
		 */
		public function setProject(
			int $user_id,
			int $project_id,
			Request $request,
			UserRepository $userRepository,
			ProjectRepository $projectRepository,
			EntityManagerInterface $manager,
			TranslatorInterface $translator
		): Response
		{
				$project = $projectRepository->find($project_id);

				if (!$project instanceof Project) {
						throw new NotFoundException("The project was not found.");
				}

				$user = $userRepository->find($user_id);

				if (!$user instanceof User) {
						throw new NotFoundException($translator->trans("User not found.", [], null, $request->getLocale()), "user_not_found");
				}

				$this->denyAccessUnlessGranted(UserVoter::SET_PROJECT, $user);

				$user->setProject($project);

				$manager->flush();

				return new Response("", Response::HTTP_NO_CONTENT);
		}
}
