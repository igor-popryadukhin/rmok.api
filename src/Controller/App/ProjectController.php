<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\DBAL\LogActionType;
use App\Entity\Project;
use App\Entity\Status;
use App\Entity\StatusGroup;
use App\Exception\Http\ForbiddenException;
use App\Exception\Http\InternalServerError;
use App\Exception\Http\NotFoundException;
use App\Exception\Http\UnprocessableEntity;
use App\Message\SystemNotification;
use App\Repository\ProjectRepository;
use App\Repository\StatusGroupRepository;
use App\Repository\StatusRepository;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class ProjectController
 *
 * @package App\Controller\App
 * @Route("/projects")
 */
class ProjectController extends AbstractController
{
    /**
     * @Route(methods={"GET"})
     * @param Request                                                      $request
     * @param \App\Component\CommandBus\CommandBus                         $commandBus
     * @param \Symfony\Component\Serializer\Normalizer\NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws \App\Exception\Http\BadRequestException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function findProjects(
        Request             $request,
        CommandBus          $commandBus,
        NormalizerInterface $normalizer
    ): JsonResponse
    {
        /** @var \Doctrine\ORM\Tools\Pagination\Paginator $paginator */
        $paginator = $commandBus
            ->get("ProjectFind")
            ->setup(new Input($request->query->all()))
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
     * @param int        $id
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function edit(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        if(!$this->isGranted("ROLE_ADMIN") && !$this->isGranted("ROLE_CCM")){
            throw $this->createAccessDeniedException();
        }

        $input = new Input($request->toArray());
        $input->setParameter("project_id", $id);

        $commandBus->get("ProjectEdit")
            ->setup($input)
            ->handle();

        return new Response("", Response::HTTP_OK);
    }

    /**
     * Удаление проекта.
     *
     * @Route(
     *     path="/{project_id}",
     *     methods={"DELETE"}
     *     )
     * @param int        $project_id
     * @param CommandBus $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     * @throws \App\Exception\Http\BadRequestException
     */
    public function delete(int $project_id, CommandBus $commandBus): Response
    {
        if(!$this->isGranted("ROLE_ADMIN") && !$this->isGranted("ROLE_CCM")){
            throw $this->createAccessDeniedException();
        }

        $input = new Input();
        $input->setParameter("project_id", $project_id);

        $commandBus
            ->get("ProjectDelete")
            ->setup($input)
            ->validate()
            ->handle();

        return new Response();
    }

    /**
     * Получить участников проекта.
     *
     * @Route(
     *     path="/{project_id}/members",
     *     requirements={"project_id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                                                          $project_id
     * @param Request                                                      $request
     * @param CommandBus                                                   $commandBus
     * @param \Symfony\Component\Serializer\Normalizer\NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function getMembers(
        int                 $project_id,
        Request             $request,
        CommandBus          $commandBus,
        NormalizerInterface $normalizer
    ): JsonResponse
    {
        $input = new Input();
        $input->setParameter("project_id", $project_id);
        $input->setParameter("offset", $request->get("offset", 0));
        $input->setParameter("count", $request->get("count", 50));

        $data = $commandBus
            ->get("ProjectGetMembers")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData();

        return $this->json($data);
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
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return void
     */
    public function create(Request $request, CommandBus $commandBus): JsonResponse
    {
        if(!$this->isGranted("ROLE_ADMIN") && !$this->isGranted("ROLE_CCM")){
            throw $this->createAccessDeniedException();
        }

        $input = new Input();

        if ($request->request->has("name")) {
            $input->setParameter("name", $request->get("name"));
        }

        if ($request->request->has("scenario")) {
            $input->setParameter("scenario", $request->get("scenario"));
        }

        $data = $commandBus
            ->get("ProjectCreate")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData();

        return $this->json($data, 201);
    }

    /**
     * Добавить одного и более участников проекта.
     *
     * @Route(
     *     path="/{project_id}/members",
     *     methods={"POST"}
     *  )
     * @param int                                              $project_id
     * @param Request                                          $request
     * @param CommandBus                                       $commandBus
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     * @param \App\Repository\ProjectRepository                $projectRepository
     *
     * @return Response
     */
    public function addMembers(
        int                 $project_id,
        Request             $request,
        CommandBus          $commandBus,
        MessageBusInterface $messageBus,
        ProjectRepository   $projectRepository
    ): Response
    {
        if(!$this->isGranted("ROLE_ADMIN") && !$this->isGranted("ROLE_CCM")){
            throw $this->createAccessDeniedException();
        }

        $input = new Input();
        $input->setParameter("project_id", $project_id);
        $input->setParameter("user_ids", $request->request->all());

        $commandBus
            ->get("ProjectAddMembers")
            ->setup($input)
            ->validate()
            ->handle();

        $project = $projectRepository->find($project_id);

        if ($project instanceof Project) {
            foreach ($input->getParameter("user_ids", []) as $user_id) {
                $userName = join(" ", [$this->getUser()->getFirstName(), $this->getUser()->getLastName()]);
                $textMessage = sprintf("%s включил(ла) Вас в проект %s", $userName, $project->getName());

                $messageBus->dispatch(new SystemNotification($textMessage, $user_id));
            }
        }


        return new Response();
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
     * @param int                                              $project_id
     * @param int                                              $member_id
     * @param CommandBus                                       $commandBus
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     * @param \App\Repository\ProjectRepository                $projectRepository
     *
     * @return Response
     */
    public function deleteMember(
        int                 $project_id,
        int                 $member_id,
        CommandBus          $commandBus,
        MessageBusInterface $messageBus,
        ProjectRepository   $projectRepository
    ): Response
    {
        if(!$this->isGranted("ROLE_ADMIN") && !$this->isGranted("ROLE_CCM")){
            throw $this->createAccessDeniedException();
        }

        $input = new Input();
        $input->setParameter("project_id", $project_id);
        $input->setParameter("user_ids", [$member_id]);

        $commandBus
            ->get("ProjectDeleteMembers")
            ->setup($input)
            ->validate()
            ->handle();

        $project = $projectRepository->find($project_id);

        if ($project instanceof Project) {
            $userName = join(" ", [$this->getUser()->getFirstName(), $this->getUser()->getLastName()]);
            $textMessage = sprintf("%s исключил(ла) Вас из проекта %s", $userName, $project->getName());

            $messageBus->dispatch(new SystemNotification($textMessage, $member_id));
        }

        return new Response();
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
     * @param int        $project_id
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function deleteMembers(
        int        $project_id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        if(!$this->isGranted("ROLE_ADMIN") && !$this->isGranted("ROLE_CCM")){
            throw $this->createAccessDeniedException();
        }

        $input = new Input();
        $input->setParameter("project_id", $project_id);
        $input->setParameter("user_ids", $request->get("member_ids"));

        $commandBus
            ->get("ProjectDeleteMembers")
            ->setup($input)
            ->validate()
            ->handle();

        return new Response();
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
        if(!$this->isGranted("ROLE_ADMIN") && !$this->isGranted("ROLE_CCM")){
            throw $this->createAccessDeniedException();
        }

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
     *     methods={"PATCH"}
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
        if(!$this->isGranted("ROLE_ADMIN") && !$this->isGranted("ROLE_CCM")){
            throw $this->createAccessDeniedException();
        }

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
        if(!$this->isGranted("ROLE_ADMIN") && !$this->isGranted("ROLE_CCM")){
            throw $this->createAccessDeniedException();
        }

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
        if(!$this->isGranted("ROLE_ADMIN") && !$this->isGranted("ROLE_CCM")){
            throw $this->createAccessDeniedException();
        }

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
        if(!$this->isGranted("ROLE_ADMIN") && !$this->isGranted("ROLE_CCM")){
            throw $this->createAccessDeniedException();
        }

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
     *     methods={"PATCH"}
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
