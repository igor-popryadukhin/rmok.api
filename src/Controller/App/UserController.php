<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Src\Classes\AbstractController;
use Src\DBAL\LogActionType;
use Src\DBAL\UserStatusType;
use Src\Entity\Contact;
use Src\Entity\ContactIntegration;
use Src\Entity\Organization;
use Src\Entity\Project;
use Src\Entity\User;
use Src\Entity\UserGroup;
use Src\Entity\UserPBXConfig;
use Src\Entity\UserRole;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\NotFoundException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Repository\ContactIntegrationRepository;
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
     * @param Request             $request
     * @param UserRepository      $userRepository
     * @param NormalizerInterface $normalizer
     * @param PropertyValidator   $propertyValidator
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

        $role_use = null; // Тип роли
        if ($request->query->has("role_use")) {
            $role_use = $request->get("role_use");
        }

        // Массив идентификаторов ролей.
        $roles = []; // TODO: В будущем можно выполнять поиск только в определённых ролях.

        $group_id = -1; // -1 не позволит выбрать ни одного пользователя.
        if ($currentUser->isSuperAdmin()) {
            $group_id = $request->get("group_id", 0);
        }

        if ($currentUser->getGroup() instanceof UserGroup) {
            $group_id = $currentUser->getGroup()->getId();
        }

        // Грант на возможность просматривать пользователей за пределами своей группы
        if ($this->isGranted(UserVoter::VIEW_OUTSIDE_YOUR_GROUP, new User())) {
            $group_id = $request->get("group_id", 0);
        }

        if ($request->query->has("target_users")) {
            // Если хотим загрузить только выбранных пользователей
            $users = $userRepository->findUsersByIds($request->get("target_users"));
        } else {

            $order_by = [];
            // параметры сортировки
            if ($request->query->has("order_by")) {
                foreach ((array)$request->get("order_by", []) as $orderBy => $value) {
                    switch ($orderBy) {
                        // Сортировка по имени пользователя.
                        case "name":
                        {
                            $order_by["u.last_name"] = strtoupper($value);
                            $order_by["u.first_name"] = strtoupper($value);
                            break;
                        }
                        // Сортировка по названию проекта.
                        case "project":
                        {
                            $order_by["project.name"] = strtoupper($value);
                            break;
                        }
                        // Сортировка по названию группы.
                        case "group":
                        {
                            $order_by["group.name"] = strtoupper($value);
                            break;
                        }
                        // Сортировка по названию роли.
                        case "role":
                        {
                            $order_by["role.name"] = strtoupper($value);
                            break;
                        }
                        // Сортировка по дате регистрации.
                        case "registration_date":
                        {
                            $order_by["u.created_at"] = strtoupper($value);
                            break;
                        }
                    }
                }
            }

            $users = $userRepository->findUsers([
                "q" => $request->get("q", ""),
                "group_id" => $group_id,
                "project_id" => $request->get("project_id", 0),
                "roles" => $roles,
                "role_use" => $role_use,
                "order_by" => $order_by,
                "offset" => $request->get("offset", 0),
                "count" => $request->get("count", 100),
            ]);
        }

        $fields = $request->get("props", []);
        $fields[] = "role";

        $usersNormalized = $normalizer->normalize($users->getData(), "json", [
            ...$fields
        ]);

        $this->logInfo(LogActionType::USER_GETUSERS);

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
     * @param Request                $request
     * @param UserRoleRepository     $userRoleRepository
     * @param UserGroupRepository    $userGroupRepository
     * @param OrganizationRepository $organizationRepository
     * @param EntityManagerInterface $entityManager
     * @param PropertyValidator      $propertyValidator
     *
     * @return Response
     * @throws BadRequestException
     * @throws UnprocessableEntity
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

        $propertyValidator->validate($request->request->all(), UserScheme::class);

        $newUser = new User();
        $newUser->setLogin($request->get("login"));
        $newUser->setPassword(password_hash($request->get("password"), PASSWORD_BCRYPT));
        $newUser->setFirstName($request->get("first_name"));
        $newUser->setLastName($request->get("last_name"));
        $newUser->setMiddleName($request->get("middle_name"));
        $newUser->setEmail($request->get("email"));
        $newUser->setPhone($request->get("phone"));
        $newUser->setStatus(UserStatusType::DO_NOT_DISTURB);

        // Расписание по умолчанию Пн-Пт с 10:00 по 19:00
        $newUser->setSchedule(json_decode('[{"day": 1, "time": "10:00"}, {"day": 1, "time": "11:00"}, {"day": 1, "time": "12:00"}, {"day": 1, "time": "13:00"}, {"day": 1, "time": "14:00"}, {"day": 1, "time": "15:00"}, {"day": 1, "time": "16:00"}, {"day": 1, "time": "17:00"}, {"day": 1, "time": "18:00"}, {"day": 1, "time": "19:00"}, {"day": 2, "time": "10:00"}, {"day": 2, "time": "11:00"}, {"day": 2, "time": "12:00"}, {"day": 2, "time": "13:00"}, {"day": 2, "time": "14:00"}, {"day": 2, "time": "15:00"}, {"day": 2, "time": "16:00"}, {"day": 2, "time": "17:00"}, {"day": 2, "time": "18:00"}, {"day": 2, "time": "19:00"}, {"day": 3, "time": "10:00"}, {"day": 3, "time": "11:00"}, {"day": 3, "time": "12:00"}, {"day": 3, "time": "13:00"}, {"day": 3, "time": "14:00"}, {"day": 3, "time": "15:00"}, {"day": 3, "time": "16:00"}, {"day": 3, "time": "17:00"}, {"day": 3, "time": "18:00"}, {"day": 3, "time": "19:00"}, {"day": 4, "time": "10:00"}, {"day": 4, "time": "11:00"}, {"day": 4, "time": "12:00"}, {"day": 4, "time": "13:00"}, {"day": 4, "time": "14:00"}, {"day": 4, "time": "15:00"}, {"day": 4, "time": "16:00"}, {"day": 4, "time": "17:00"}, {"day": 4, "time": "18:00"}, {"day": 4, "time": "19:00"}, {"day": 5, "time": "10:00"}, {"day": 5, "time": "11:00"}, {"day": 5, "time": "12:00"}, {"day": 5, "time": "13:00"}, {"day": 5, "time": "14:00"}, {"day": 5, "time": "15:00"}, {"day": 5, "time": "16:00"}, {"day": 5, "time": "17:00"}, {"day": 5, "time": "18:00"}, {"day": 5, "time": "19:00"}]'));

        // Роли с расширенными правами, могут задавать только "администратор" и "руководитель колл-центра"
        $role = $userRoleRepository->find($request->get("role_id", 0));
        if ($role instanceof UserRole) {
            $newUser->setRole($role);
        } else {
            throw new UnprocessableEntity("Невозможно продолжить запрос, так как выбранная вами роль недоступна", "role_unavailable");
        }

        // Только супер администратор может устанавливать организацию.
        if ($request->request->has("organization_id")) {
            $organization = $organizationRepository->find($request->get("organization_id"));
            if ($organization instanceof Organization) {
                $newUser->setOrganization($organization);
            } else {
                $newUser->setOrganization($currentUser->getOrganization());
            }
        } else {
            $newUser->setOrganization($currentUser->getOrganization());
        }

        // Группа
        if ($request->request->has("group_id")) {
           $newUser->setGroup($userGroupRepository->find((int)$request->get("group_id")));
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
            $PBXConfig->setUser($newUser);
            $newUser->setPbxConfig($PBXConfig);

            $propertyValidator->validateEntity($PBXConfig);
        }

        $propertyValidator->validateEntity($newUser, null, [
            "message" => "An error occured while creating a new record"
        ]);

        $this->denyAccessUnlessGranted(UserVoter::CREATE, $newUser);

        $entityManager->persist($newUser);
        $entityManager->flush();

        $this->logInfo(LogActionType::USER_USERCREATE, [
            "id" => $newUser->getId()
        ]);

        return $this->json([
            "id" => $newUser->getId()
        ]);
    }


    /**
     * @Route(
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"PATCH"}
     *     )
     * @param int                          $id
     * @param Request                      $request
     * @param UserRepository               $userRepository
     * @param UserRoleRepository           $userRoleRepository
     * @param UserGroupRepository          $userGroupRepository
     * @param ProjectRepository            $projectRepository
     * @param ContactIntegrationRepository $contactIntegrationRepository
     * @param EntityManagerInterface       $entityManager
     * @param TranslatorInterface          $translator
     * @param PropertyValidator            $propertyValidator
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
        ProjectRepository $projectRepository,
        ContactIntegrationRepository $contactIntegrationRepository,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
        PropertyValidator $propertyValidator
    ): Response
    {
        $propertyValidator->validate($request->request->all(), UserScheme::class);

        $targetUser = $userRepository->find($id);

        if (!$targetUser instanceof User) {
            throw new NotFoundException($translator->trans("User not found."), "user_not_found");
        }

        $this->denyAccessUnlessGranted(UserVoter::EDIT, $targetUser);

        $targetUser->setLogin($request->get("login", $targetUser->getLogin()));

        if ($request->request->has("password")) {
            $targetUser->setPassword(password_hash($request->get("password"), PASSWORD_BCRYPT));
        }

        $targetUser->setFirstName($request->get("first_name", $targetUser->getFirstName()));
        $targetUser->setLastName($request->get("last_name", $targetUser->getLastName()));
        $targetUser->setMiddleName($request->get("middle_name", $targetUser->getMiddleName()));
        $targetUser->setEmail($request->get("email", $targetUser->getEmail()));
        $targetUser->setPhone($request->get("phone", $targetUser->getPhone()));

        if ($request->request->has("project_id")) {
            $this->denyAccessUnlessGranted(UserVoter::SET_PROJECT, $targetUser);
            $targetUser->setProject($entityManager->getRepository(Project::class)->find($request->get("project_id")));
        }

        if ($request->request->has("organization_id")) {
            $targetUser->setOrganization($entityManager->getRepository(Organization::class)->find($request->get("organization_id")));
        }

        // Role
        if ($request->request->has("role_id")) {
            $role = $userRoleRepository->find($request->get("role_id"));
            $targetUser->setRole($role);
        }

        // Group
        if ($request->request->has("group_id")) {
            $group = $userGroupRepository->find($request->get("group_id"));
            $targetUser->setGroup($group);
        } else {
            $targetUser->setGroup(null);
        }

        // PBX Config
        if ($request->request->has("pbx_config")) {
            $config = $request->get("pbx_config");

            $PBXConfig = $targetUser->getPbxConfig() ?? new UserPBXConfig();
            $PBXConfig->setDisplayName($config["display_name"]);
            $PBXConfig->setLogin($config["login"]);
            $PBXConfig->setPassword($config["password"]);
            $PBXConfig->setServer($config["server"]);
            $PBXConfig->setPort($config["port"]);
            $PBXConfig->setUser($targetUser);

            $propertyValidator->validateEntity($PBXConfig, null, [
                "message" => "An error occurred while filling in the PBX parameters!"
            ]);

            $targetUser->setPbxConfig($PBXConfig);
        }

        if ($request->request->has("projects")) {

            /** @var Project $project */
            foreach ($targetUser->getProjects() as $project) {
                $targetUser->getProjects()->removeElement($project);
                $project->getMembers()->removeElement($targetUser);
            }
            $entityManager->flush();

            foreach ($request->get("projects", []) as $projectId) {
                $project = $projectRepository->find($projectId);
                if (!$targetUser->getProjects()->contains($project)) {
                    $targetUser->getProjects()->add($project);
                    $project->getMembers()->add($targetUser);
                }
            }

            // Сопоставление Проект:Пользователь
            $targetUser->getProjects()->forAll(function ($key, Project $element) use ($entityManager, $targetUser, $contactIntegrationRepository) {
                if ($contactIntegrationRepository->count([ "user" => $targetUser->getId(), "project"  => $element->getId()]) == 0) {
                    // Если конфигурация не существует, то создаём её.

                    $integration = new ContactIntegration();
                    $integration->setUser($targetUser);
                    $integration->setProject($element);
                    $integration->setOrganization($targetUser->getOrganization());

                    $entityManager->persist($integration);
                }
                return true;
            });
        }

        $propertyValidator->validateEntity($targetUser, null, [
            "message" => "Произошла ошибка, во время обновления данных пользователя."
        ]);

        // Проверяем, а то вдруг изменили данные которые нельзя изменять ))
        // TODO: Временно убираем проверку разрешений
        // $this->denyAccessUnlessGranted(UserVoter::EDIT, $targetUser);

        $entityManager->flush();

        $this->logInfo(LogActionType::USER_USEREDIT, [
            "id" => $id
        ]);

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
     * @param int                    $user_id
     * @param Request                $request
     * @param UserRepository         $userRepository
     * @param ContactRepository      $contactRepository
     * @param EntityManagerInterface $entityManager
     * @param PropertyValidator      $validator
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
                // Удаление контактов
                $targetUser->getContacts()
                    ->forAll(function (Contact $contact) {
                        $contact->delete();
                        return true;
                    });
            }

            // Устанавливаю дату удаления, она же будет означать, что пользователь удалён.
            $targetUser->setDeletedAt(new DateTime());

            $entityManager->flush();
            $entityManager->commit();
        } catch (Exception $exception) {
            $entityManager->rollback();
            throw $exception;
        }

        $this->logInfo(LogActionType::USER_DELETE, [
            "id" => $user_id
        ]);

        // Теперь это пользователь для Doctrine не существует!
        return new Response("", Response::HTTP_NO_CONTENT);
    }


    /**
     * @Route(
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"GET"}
     *     )
     * @param int                 $id
     * @param Request             $request
     * @param UserRepository      $userRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getById(
        int $id,
        Request $request,
        UserRepository $userRepository,
        NormalizerInterface $normalizer
    ): JsonResponse
    {
        $user = $userRepository->find($id);

        if (!$user instanceof User) {
            throw new NotFoundException("User not found.", "user_not_found");
        }

        // $this->denyAccessUnlessGranted(UserVoter::VIEW, $user);

        $fields = array_map(function ($e) {
            return trim($e);
        }, explode(",", $request->get("fields", "role,organization,project")));

        $userNormalized = $normalizer->normalize($user, "json", $fields);

        $this->logInfo(LogActionType::USER_GETBYID, [
            "id" => $id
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
     * @param int                    $user_id
     * @param int                    $project_id
     * @param Request                $request
     * @param UserRepository         $userRepository
     * @param ProjectRepository      $projectRepository
     * @param EntityManagerInterface $manager
     * @param TranslatorInterface    $translator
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

        $this->logInfo(LogActionType::USER_SETPROJECT, [
            "id" => $user_id,
            "project_id" => $project_id
        ]);

        return new Response("", Response::HTTP_NO_CONTENT);
    }
}
