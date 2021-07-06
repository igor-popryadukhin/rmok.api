<?php

namespace Src\Controller\App;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use HTMLPurifier;
use Src\Classes\AbstractController;
use Src\DBAL\LogActionType;
use Src\DBAL\RoleUseType;
use Src\Entity\Organization;
use Src\Entity\Project;
use Src\Entity\Status;
use Src\Entity\StatusGroup;
use Src\Entity\User;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ForbiddenException;
use Src\Exception\Http\NotFoundException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Repository\OrganizationRepository;
use Src\Repository\ProjectRepository;
use Src\Repository\StatusGroupRepository;
use Src\Repository\StatusRepository;
use Src\Repository\UserRepository;
use Src\Security\Voter\ProjectVoter;
use Src\Validator\PropertyValidator\Constraints\ProjectScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\Validator\Constraints as Assert;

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

        $this->logInfo(LogActionType::PROJECT_FINDPROJECTS);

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

        $this->logInfo(LogActionType::PROJECT_GETBYID, [
            "id" => $project_id
        ]);

        return $this->json($projectNormalized);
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

        $projectNormalized = $normalizer->normalize($members, null, []);

        return $this->json($projectNormalized);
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

        $this->logInfo(LogActionType::PROJECT_MYPROJECT);

        return $this->json($projectNormalized);
    }


    /**
     * @Route(methods={"POST"})
     * @param Request                $request
     * @param OrganizationRepository $organizationRepository
     * @param UserRepository         $userRepository
     * @param PropertyValidator      $propertyValidator
     * @param EntityManagerInterface $entityManager
     * @param HTMLPurifier           $htmlPurifier
     *
     * @return Response
     * @throws BadRequestException
     * @throws UnprocessableEntity
     */
    public function create(
        Request $request,
        OrganizationRepository $organizationRepository,
        UserRepository $userRepository,
        PropertyValidator $propertyValidator,
        EntityManagerInterface $entityManager,
        HTMLPurifier $htmlPurifier
    )
    {
        $propertyValidator->validate($request->request->all(), ProjectScheme::class);

        $project = new Project();
        $project->setName($request->get("name"));

        // Только администратор может проекту, установить произвольную организацию.
        if ($this->getUser()->isSuperAdmin()) { // only regular user with 'project.set_organization' permission can set project's organization or 'super-admin' user (see ProjectVoter::canSetOrganization method)
            $organization = $organizationRepository->find($request->get("organization_id", 0));

            if (!$organization instanceof Organization) {
                throw new UnprocessableEntity("Organization unavailable", "organization_unavailable");
            }

            $project->setOrganization($organization);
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
                $status->setName($child['name']);
                $status->setActions($child['actions']);
                $status->setGroup($statusGroup);
                $status->setOrganization($project->getOrganization());
                $status->setProject($project);

                $entityManager->persist($status);

                $statusGroup->getStatuses()->add($status);
            }

            $entityManager->persist($statusGroup);

            $statuses->add($statusGroup);
        }
        $project->setStatuses($statuses);

        // HTMLPurifier чистим от XSS, но теги от WYSIWYG работают
        $project->setScenario($htmlPurifier->purify($request->get("scenario")));

        $propertyValidator->validateEntity($project);

        $entityManager->persist($project);
        $entityManager->flush();

        $this->logInfo(LogActionType::PROJECT_CREATE);

        return new Response("", Response::HTTP_CREATED);
    }


    /**
     * @Route(
     *     path="/{project_id}",
     *     methods={"POST"}
     *     )
     * @param int                    $project_id
     * @param Request                $request
     * @param UserRepository         $userRepository
     * @param ProjectRepository      $projectRepository
     * @param StatusRepository       $statusRepository
     * @param StatusGroupRepository  $statusGroupRepository
     * @param PropertyValidator      $propertyValidator
     * @param EntityManagerInterface $entityManager
     * @param HTMLPurifier           $htmlPurifier
     *
     * @return Response
     * @throws BadRequestException
     * @throws NotFoundException
     */
    public function Edit(
        int                    $project_id,
        Request                $request,
        UserRepository         $userRepository,
        ProjectRepository      $projectRepository,
        StatusRepository       $statusRepository,
        StatusGroupRepository  $statusGroupRepository,
        PropertyValidator      $propertyValidator,
        EntityManagerInterface $entityManager,
        HTMLPurifier           $htmlPurifier
    ): Response
    {
        $propertyValidator->validate($request->request->all(), ProjectScheme::class);

        $project = $projectRepository->find($project_id);

        if (!$project instanceof Project) {
            throw new NotFoundException("Project not found", "project_not_found");
        }

        $project->setName($request->get("name", $project->getName()));
        $project->setScenario($htmlPurifier->purify($request->get("scenario", $project->getScenario())));

        // Данный механизм только включает членство
        foreach ($request->get("members", []) as $member_id) {
            $member = $userRepository->find($member_id);

            // Несли член удалён или не существует.
            if (!$member instanceof User)
                continue;

            // Проверяю наличиие членства
            if (!$project->getMembers()->contains($member))
                $project->getMembers()->add($member);
        }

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
                $status->setActions($child["actions"]);
                $status->setGroup($statusGroup);
                $status->setOrganization($project->getOrganization());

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

        $this->logInfo(LogActionType::PROJECT_PUT, [
            "id" => $project_id
        ]);

        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * Добавить одного и более участникоа проекта.
     *
     * @Route(
     *     path="/{project_id}/members",
     *     methods={"POST"}
     *  )
     * @param int                    $project_id
     * @param Request                $request
     * @param ProjectRepository      $projectRepository
     * @param UserRepository         $userRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws NotFoundException
     * @throws BadRequestException
     */
    public function addMembers(
        int                    $project_id,
        Request                $request,
        ProjectRepository      $projectRepository,
        UserRepository         $userRepository,
        EntityManagerInterface $entityManager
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

        foreach ($users as $user) {
            if (!$project->getMembers()->contains($user)) {
                $project->getMembers()->add($user);
            }
        }

        if ($project->getMembers()->isDirty()) {
            $entityManager->flush();
        }

        return new Response("", Response::HTTP_OK);
    }

    /**
     * Удалить одного участникапроекта.
     *
     * @Route(
     *     path="/{project_id}/members/{member_id}",
     *     requirements={
     *          "project_id": "\d+",
     *          "member_id": "\d+"
     *      },
     *     methods={"DELETE"}
     *  )
     * @param int                    $project_id
     * @param int                    $member_id
     * @param ProjectRepository      $projectRepository
     * @param UserRepository         $userRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function deleteMember(
        int                    $project_id,
        int                    $member_id,
        ProjectRepository      $projectRepository,
        UserRepository         $userRepository,
        EntityManagerInterface $entityManager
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

        $project->getMembers()->removeElement($member);

        if ($project->getMembers()->isDirty()) {
            $entityManager->flush();
            return new Response("", Response::HTTP_OK);
        }

        throw new  NotFoundException("");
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
     * @param int                    $project_id
     * @param Request                $request
     * @param ProjectRepository      $projectRepository
     * @param UserRepository         $userRepository
     * @param PropertyValidator      $propertyValidator
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws BadRequestException
     * @throws NotFoundException
     */
    public function deleteMembers(
        int                    $project_id,
        Request                $request,
        ProjectRepository      $projectRepository,
        UserRepository         $userRepository,
        PropertyValidator      $propertyValidator,
        EntityManagerInterface $entityManager
    ): Response
    {
        $propertyValidator->validate($request->query->all(), [
            "member_ids" => [
                new Assert\Type("array"),
                new Assert\Count(["min" => 1]),
            ]
        ]);

        $project = $projectRepository->find($project_id);

        if (!$project instanceof Project) {
            throw new NotFoundException("Project deleted or locked.", "project_deleted_or_locked");
        }

        $users = $userRepository->findBy([
            "id" => $request->get("member_ids", [])
        ]);

        // Удаление ассоциаций.
        foreach ($users as $user) {
            $project->getMembers()->removeElement($user);
        }

        if ($project->getMembers()->isDirty()) {
            $entityManager->flush();
        }

        return new Response("", Response::HTTP_OK);
    }


    /**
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
        int $project_id,
        ProjectRepository $projectRepository,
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
}
