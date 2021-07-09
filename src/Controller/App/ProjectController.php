<?php

namespace Src\Controller\App;

use Doctrine\DBAL\Exception\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Src\Classes\AbstractController;
use Src\DBAL\LogActionType;
use Src\DBAL\RoleUseType;
use Src\Entity\ContactIntegration;
use Src\Entity\Project;
use Src\Entity\Status;
use Src\Entity\StatusGroup;
use Src\Entity\User;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ForbiddenException;
use Src\Exception\Http\InternalServerError;
use Src\Exception\Http\NotFoundException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Repository\ContactIntegrationRepository;
use Src\Repository\ProjectRepository;
use Src\Repository\StatusGroupRepository;
use Src\Repository\StatusRepository;
use Src\Repository\UserRepository;
use Src\Security\Voter\ProjectVoter;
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
 * Class ProjectController
 *
 * @package Src\Controller\App
 * @Route("/projects")
 */
class ProjectController extends AbstractController
{
    /**
     * @Route(methods={"GET"})
     * @param Request             $request
     * @param ProjectRepository   $projectRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function findProjects(Request $request, ProjectRepository $projectRepository, NormalizerInterface $normalizer): JsonResponse
    {
        $currentUser = $this->getUser();

        $member_id = $request->get("member_id", 0);

        if ($currentUser->getRole()->getUse() === RoleUseType::FOR_CALLS) {
            // Операторы видят только свои проекты
            $member_id = $currentUser->getId();
        }

        $projects = $projectRepository->findProjects([
            "q" => $request->get("q", ""),
            "member_id" => $member_id,
            "offset" => $request->get("offset", 0),
            "count" => $request->get("count", 100),
        ]);

        $projectsNormalized = $normalizer->normalize($projects->getQuery()->getResult(), null, []);

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $projects->count()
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
     * @param int                 $project_id
     * @param Request             $request
     * @param ProjectRepository   $projectRepository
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

        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $project);

        if (!$project instanceof Project) {
            throw new NotFoundException($translator->trans("The project was not found.", [], null, $request->getLocale()));
        }

        $projectNormalized = $normalizer->normalize($project, "json", [
            "organization", "members", "statuses" => ["children"], "scenario"
        ]);

        return $this->json($projectNormalized);
    }

    /**
     * Редактирует проект.
     *
     * @Route(
     *     path="/{id}",
     *     methods={"PATCH"}
     * )
     * @param int                    $id
     * @param Request                $request
     * @param ProjectRepository      $projectRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function edit(
        int                    $id,
        Request                $request,
        ProjectRepository      $projectRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $project = $projectRepository->find($id);

        if (!$project instanceof Project) {
            throw new NotFoundException("The project was not found.");
        }

        $old_name = $project->getName();
        $old_scenario = $project->getScenario();

        $project->setName($request->get("name", $old_name));
        $project->setScenario($request->get("scenario", $old_scenario));

        $entityManager->flush();

        $this->logInfo(LogActionType::PROJECT_EDIT, [
            "old_name" => $old_name,
            "old_scenario" => $old_scenario,
            "new_name" => $project->getName(),
            "new_scenario" => $project->getScenario()
        ]);

        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * Удаление проекта.
     *
     * @Route(
     *     path="/{project_id}",
     *     methods={"DELETE"}
     *     )
     * @param int                    $project_id
     * @param ProjectRepository      $projectRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     */
    public function delete(
        int                    $project_id,
        ProjectRepository      $projectRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $project = $projectRepository->find($project_id);
        $entityManager->remove($project);
        $entityManager->flush();

        $this->logInfo(LogActionType::PROJECT_DELETE, [
            "id" => $project_id
        ]);

        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * Получить участников проекта.
     *
     * @Route(
     *     path="/{project_id}/members",
     *     requirements={"project_id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                 $project_id
     * @param Request             $request
     * @param ProjectRepository   $projectRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getMembers(
        int $project_id,
        Request $request,
        ProjectRepository $projectRepository,
        NormalizerInterface $normalizer
    ): JsonResponse
    {
        $project = $projectRepository->find($project_id);

        if (!$project instanceof Project) {
            throw new NotFoundException("The project was not found.");
        }

        $members = $project
            ->getMembers()
            ->slice(
                $request->get("offset", 0),
                $request->get("count", 50) // По умолчанию 50
            );

        $membersNormalized = $normalizer->normalize($members, null, []);

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $project->getMembers()->count()
            ],
            "data" => $membersNormalized
        ]);
    }


    /**
     * Get current user's project
     *
     * @Route(
     *     path="/current",
     *     methods={"GET"}
     * )
     * @param Request             $request
     * @param NormalizerInterface $normalizer
     * @param TranslatorInterface $translator
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function myProject(
        Request $request,
        NormalizerInterface $normalizer,
        TranslatorInterface $translator
    )
    {
        $project = $this->getUser()->getProject();

        if (!$project instanceof Project) {
            throw new NotFoundException($translator->trans("The project was not found.", [], null, $request->getLocale()));
        }

        $projectNormalized = $normalizer->normalize($project, "json", [
            "organization", "members", "statuses" => ["children"], "scenario"
        ]);

        return $this->json($projectNormalized);
    }


    /**
     * Создаёт новый проект.
     *
     * @Route(methods={"POST"})
     * @param Request                $request
     * @param EntityManagerInterface $entityManager
     * @param PropertyValidator      $propertyValidator
     *
     * @return JsonResponse
     * @throws BadRequestException
     */
    public function create(
        Request                $request,
        EntityManagerInterface $entityManager,
        PropertyValidator      $propertyValidator
    ): JsonResponse
    {
        $propertyValidator->validate($request->request->all(), [
            "name" => [
                new Assert\NotBlank(),
                new Assert\Length(["max" => 255]),
                new Assert\Regex(["pattern" => "/^[A-zА-я._\\-\\s+]+/i"])
            ]
        ]);

        $project = new Project();
        $project->setName($request->get("name"));
        $project->setOrganization($this->getUser()->getOrganization());

        $entityManager->persist($project);
        $entityManager->flush();

        $this->logInfo(LogActionType::PROJECT_CREATE);

        return $this->json([
            "id" => $project->getId()
        ], Response::HTTP_CREATED);
    }

    /**
     * Добавить одного и более участников проекта.
     *
     * @Route(
     *     path="/{project_id}/members",
     *     methods={"POST"}
     *  )
     * @param int                          $project_id
     * @param Request                      $request
     * @param ProjectRepository            $projectRepository
     * @param UserRepository               $userRepository
     * @param ContactIntegrationRepository $contactIntegrationRepository
     * @param EntityManagerInterface       $entityManager
     *
     * @return Response
     * @throws BadRequestException
     * @throws NotFoundException
     */
    public function addMembers(
        int                          $project_id,
        Request                      $request,
        ProjectRepository            $projectRepository,
        UserRepository               $userRepository,
        ContactIntegrationRepository $contactIntegrationRepository,
        EntityManagerInterface       $entityManager
    ): Response
    {
        $project = $projectRepository->find($project_id);

        if (!$project instanceof Project) {
            throw new NotFoundException("Project not found", "project_not_found");
        }

        $user_ids = $request->request->all();

        if (!is_array($user_ids)) {
            throw new BadRequestException("The request requires an array of identifiers.");
        }

        $users = $userRepository->findBy([
            "id" => $request->request->all()
        ]);

        // Отключаю фильтр признака удаления параметров интеграции.
        $entityManager->getFilters()->disable("contact_integration_deleted");

        $new_members = [];
        foreach ($users as $user) {
            if (!$project->getMembers()->contains($user)) {
                $new_members[] = [
                    "login" => $user->getId(),
                    "user_name" => join(" ", [$user->getFirstName(), $user->getLastName(), $user->getMiddleName()])
                ];
                $project->getMembers()->add($user);
            }

            // Достаю параметр интеграции если есть.
            $contactIntegration = $contactIntegrationRepository->findOneBy([
                "user" => $user->getId(),
                "project" => $project->getId()
            ]);

            if ($contactIntegration instanceof ContactIntegration) {
                // Отменяю удаление
                $contactIntegration->setDeleted(false);
            } else {
                // Создание нового параметра интеграции.
                $contactIntegration = new ContactIntegration();
                $contactIntegration->setUser($user);
                $contactIntegration->setProject($project);
                $contactIntegration->setOrganization($this->getUser()->getOrganization());

                $entityManager->persist($contactIntegration);
            }
        }

        $this->logInfo(LogActionType::PROJECT_ADD_MEMBERS, $new_members);
        $entityManager->flush();

        return new Response("", Response::HTTP_OK);
    }

    /**
     * Удалить одного участника проекта.
     *
     * @Route(
     *     path="/{project_id}/members/{member_id}",
     *     requirements={
     *          "project_id": "\d+",
     *          "member_id": "\d+"
     *      },
     *     methods={"DELETE"}
     *  )
     * @param int                          $project_id
     * @param int                          $member_id
     * @param ProjectRepository            $projectRepository
     * @param UserRepository               $userRepository
     * @param ContactIntegrationRepository $contactIntegrationRepository
     * @param EntityManagerInterface       $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function deleteMember(
        int                          $project_id,
        int                          $member_id,
        ProjectRepository            $projectRepository,
        UserRepository               $userRepository,
        ContactIntegrationRepository $contactIntegrationRepository,
        EntityManagerInterface       $entityManager
    ): Response
    {
        $project = $projectRepository->find($project_id);

        if (!$project instanceof Project) {
            throw new NotFoundException("Project deleted or locked.", "project_deleted_or_locked");
        }

        $member = $userRepository->find($member_id);

        if (!$member instanceof User) {
            throw new NotFoundException("The member is blocked or deleted.", "member_blocked_or_deleted");
        }

        // Отключаю текущий проект пользователя.
        $member->setProject(null);
        // Отменяю членство.
        $project->getMembers()->removeElement($member);

        // Удаление параметра интеграции если есть.
        $contactIntegration = $contactIntegrationRepository->findOneBy([
            "user" => $member->getId(),
            "project" => $project->getId()
        ]);

        if ($contactIntegration instanceof ContactIntegration) {
            $contactIntegration->setDeleted(true);
        }
        // Удаление параметра интеграции если есть.

        $entityManager->flush();
        return new Response("", Response::HTTP_OK);
    }

    /**
     * Удалить одного и более участников проекта.
     *
     * @Route(
     *     path="/{project_id}/members",
     *     requirements={
     *          "project_id": "\d+"
     *      },
     *     methods={"DELETE"}
     *  )
     * @param int                          $project_id
     * @param Request                      $request
     * @param ProjectRepository            $projectRepository
     * @param UserRepository               $userRepository
     * @param ContactIntegrationRepository $contactIntegrationRepository
     * @param PropertyValidator            $propertyValidator
     * @param EntityManagerInterface       $entityManager
     *
     * @return Response
     * @throws BadRequestException
     * @throws NotFoundException
     */
    public function deleteMembers(
        int                          $project_id,
        Request                      $request,
        ProjectRepository            $projectRepository,
        UserRepository               $userRepository,
        ContactIntegrationRepository $contactIntegrationRepository,
        PropertyValidator            $propertyValidator,
        EntityManagerInterface       $entityManager
    ): Response
    {
        $propertyValidator->validate($request->query->all(), [
            "member_ids" => [
                new Assert\NotBlank(),
                new Assert\Type("array"),
                new Assert\Count(["min" => 1]),
            ]
        ]);

        $project = $projectRepository->find($project_id);

        if (!$project instanceof Project) {
            throw new NotFoundException("Project deleted or locked.", "project_deleted_or_locked");
        }

        $members = $userRepository->findBy([
            "id" => $request->get("member_ids", [])
        ]);

        // Удаление ассоциаций.
        foreach ($members as $member) {
            // Отключаю текущий проект пользователя.
            $member->setProject(null);
            // Отменяю членство.
            $project->getMembers()->removeElement($member);

            // Удаление параметра интеграции если есть.
            $contactIntegration = $contactIntegrationRepository->findOneBy([
                "user" => $member->getId(),
                "project" => $project->getId()
            ]);

            if ($contactIntegration instanceof ContactIntegration) {
                $contactIntegration->setDeleted(true);
            }
            // Удаление параметра интеграции если есть.
        }

        if ($project->getMembers()->isDirty()) {
            $entityManager->flush();
        }

        return new Response("", Response::HTTP_OK);
    }

    /**
     * @Route(
     *     path="/{project_id}/activate",
     *     requirements={"project_id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                    $project_id
     * @param ProjectRepository      $projectRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function activate(
        int $project_id,
        ProjectRepository $projectRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $project = $projectRepository->find($project_id);

        if (!$project instanceof Project) {
            throw new NotFoundException("Project not found", "project_not_found");
        }

        if (!$this->getUser()->getProjects()->contains($project)) {
            throw new ForbiddenException("Project not found", "forbidden");
        }

        $this->getUser()->setProject($project);

        $entityManager->flush();

        $this->logInfo(LogActionType::PROJECT_ACTIVATE, [
            "id" => $project_id
        ]);

        return new Response("");
    }


    /**
     * @Route(
     *     path="/inactive",
     *     methods={"GET"}
     * )
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     */
    public function inactive(EntityManagerInterface $entityManager): Response
    {
        $this->getUser()->setProject(null); // Деактивирую текущий проект
        $entityManager->flush();

        $this->logInfo(LogActionType::PROJECT_INACTIVE);

        return new Response("");
    }

    /**
     * Получить статусы проекта.
     *
     * @Route(
     *     path="/{project_id}/statuses",
     *     requirements={"project_id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                 $project_id
     * @param ProjectRepository   $projectRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getStatuses(
        int $project_id,
        ProjectRepository $projectRepository,
        NormalizerInterface $normalizer
    ): JsonResponse
    {
        $project = $projectRepository->find($project_id);

        if (!$project instanceof Project) {
            throw new NotFoundException("The project was not found.");
        }

        $statuses = $project
            ->getStatuses();

        $statusesNormalized = $normalizer->normalize($statuses, null, ["group"]);

        return $this->json($statusesNormalized);
    }

    /**
     * Добавить статус в проект.
     *
     * @Route(
     *     path="/statuses",
     *     methods={"POST"}
     * )
     * @param Request                $request
     * @param ProjectRepository      $projectRepository
     * @param StatusGroupRepository  $statusGroupRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws NotFoundException
     * @throws UnprocessableEntity
     */
    public function addStatuses(
        Request                $request,
        ProjectRepository      $projectRepository,
        StatusGroupRepository  $statusGroupRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $project = $projectRepository->find((int)$request->get("project_id", 0));

        if (!$project instanceof Project) {
            throw new NotFoundException("The project was not found.");
        }

        $statusGroup = $statusGroupRepository->find((int)$request->get("group_id", 0));

        if (!$statusGroup instanceof StatusGroup) {
            throw new UnprocessableEntity("UnprocessableEntity StatusGroup");
        }

        $status = new Status();
        $status->setName($request->get("name"));
        $status->setOrganization($this->getUser()->getOrganization());
        $status->setProject($project);
        $status->setGroup($statusGroup);
        $status->setActions($request->get("actions", []));

        $entityManager->persist($status);
        $entityManager->flush();

        return $this->json([
            "id" => $status->getId()
        ], Response::HTTP_CREATED);
    }

    /**
     * Возвращает статус по идентификатору.
     *
     * @Route(
     *     path="/statuses/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                 $id
     * @param StatusRepository    $statusRepository
     * @param NormalizerInterface $normalizer
     *
     * @return Response
     * @throws NotFoundException
     * @throws ExceptionInterface
     */
    public function getStatusById(
        int                    $id,
        StatusRepository       $statusRepository,
        NormalizerInterface    $normalizer
    ): Response
    {
        $status = $statusRepository->find($id);

        if (!$status instanceof Status) {
            throw new NotFoundException("The status was not found.", "status_not_found");
        }

        $statusNormalized = $normalizer->normalize($status, null, ["actions"]);

        return $this->json($statusNormalized);
    }

    /**
     * Редактирует статус проекта.
     *
     * @Route(
     *     path="/statuses/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"PUT"}
     * )
     * @param int                    $id
     * @param Request                $request
     * @param StatusRepository       $statusRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function editStatuses(
        int                    $id,
        Request                $request,
        StatusRepository       $statusRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $status = $statusRepository->find($id);

        if (!$status instanceof Status) {
            throw new NotFoundException("The status was not found.", "status_not_found");
        }

        $status->setName($request->get("name", $status->getName()));
        $status->setActions($request->get("actions", $status->getActions()));

        $entityManager->flush();

        return new Response("", Response::HTTP_OK);
    }

    /**
     * Редактирует статус проекта.
     *
     * @Route(
     *     path="/statuses/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"DELETE"}
     * )
     * @param int                    $id
     * @param StatusRepository       $statusRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function deleteStatus(
        int                    $id,
        StatusRepository       $statusRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $status = $statusRepository->find($id);

        if (!$status instanceof Status) {
            throw new NotFoundException("The status was not found.", "status_not_found");
        }

        $entityManager->remove($status);
        $entityManager->flush();

        return new Response("", Response::HTTP_OK);
    }

    /**
     * Добавить группу статуса.
     *
     * @Route(
     *     path="/statuses/groups",
     *     methods={"POST"}
     * )
     * @param Request                $request
     * @param ProjectRepository      $projectRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function addStatusesGroup(
        Request                $request,
        ProjectRepository      $projectRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $project = $projectRepository->find($request->get("project_id", 0));

        if (!$project instanceof Project) {
            throw new NotFoundException("The project was not found.");
        }

        $statusGroup = new StatusGroup();
        $statusGroup->setProject($project);
        $statusGroup->setOrganization($this->getUser()->getOrganization());
        $statusGroup->setName($request->get("name"));
        $statusGroup->setColor($request->get("color"));

        $entityManager->persist($statusGroup);
        $entityManager->flush();

        return $this->json([
            "id" => $statusGroup->getId()
        ], Response::HTTP_CREATED);
    }

    /**
     * Получить группу статуса по идентификатору.
     *
     * @Route(
     *     path="/statuses/groups/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                   $id
     * @param StatusGroupRepository $statusGroupRepository
     * @param NormalizerInterface   $normalizer
     *
     * @return Response
     * @throws NotFoundException
     * @throws ExceptionInterface
     */
    public function getStatusesGroup(
        int                   $id,
        StatusGroupRepository $statusGroupRepository,
        NormalizerInterface   $normalizer
    ): Response
    {
        $statsGroup = $statusGroupRepository->find($id);

        if (!$statsGroup instanceof StatusGroup) {
            throw new NotFoundException("The status group was not found.");
        }

        $statsGroupNormalized = $normalizer->normalize($statsGroup);

        return $this->json($statsGroupNormalized);
    }

    /**
     * Редактирует имя и цвет группы статуса.
     *
     * @Route(
     *     path="/statuses/groups/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"PUT"}
     * )
     * @param int                    $id
     * @param Request                $request
     * @param StatusGroupRepository  $statusGroupRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function editStatusesGroup(
        int                    $id,
        Request                $request,
        StatusGroupRepository  $statusGroupRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $statsGroup = $statusGroupRepository->find($id);

        if (!$statsGroup instanceof StatusGroup) {
            throw new NotFoundException("The status group was not found.");
        }

        $statsGroup->setName($request->get("name", $statsGroup->getName()));
        $statsGroup->setColor($request->get("color", $statsGroup->getColor()));

        $entityManager->flush();

        return new Response("", Response::HTTP_OK);
    }

    /**
     * Удалить группу статуса.
     *
     * @Route(
     *     path="/statuses/groups/{group_id}",
     *     requirements={"project_id": "\d+"},
     *     methods={"DELETE"}
     * )
     * @param int                    $group_id
     * @param StatusGroupRepository  $statusGroupRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws InternalServerError
     */
    public function deleteStatusesGroup(
        int                    $group_id,
        StatusGroupRepository  $statusGroupRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $statsGroup = $statusGroupRepository->find($group_id);

        if (!$statsGroup instanceof StatusGroup) {
            throw new NotFoundException("The status group was not found.");
        }

        $entityManager->remove($statsGroup);
        try {
            $entityManager->flush();
        } catch (Exception $exception) {
            if ($exception instanceof DriverException) {
                if ($exception->getErrorCode() === 1451) {
                    throw new ForbiddenException("The group cannot be deleted. Already as it is already in use.");
                }
            }

            throw new InternalServerError("Internal server error.", $exception->getCode());
        }

        return new Response("", Response::HTTP_OK);
    }
}
