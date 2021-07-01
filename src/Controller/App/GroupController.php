<?php

namespace Src\Controller\App;

use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\DBAL\LogActionType;
use Src\Entity\Organization;
use Src\Entity\User;
use Src\Entity\UserGroup;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\NotFoundException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Repository\OrganizationRepository;
use Src\Repository\UserGroupRepository;
use Src\Repository\UserRepository;
use Src\Security\Voter\GroupVoter;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class GroupController
 *
 * @package Src\Controller\App
 * @Route("/groups")
 */
class GroupController extends AbstractController
{
    /**
     * @Route(methods={"GET"})
     * @param Request             $request
     * @param UserGroupRepository $userGroupRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function find(
        Request $request,
        UserGroupRepository $userGroupRepository,
        NormalizerInterface $normalizer
    ): JsonResponse
    {

        if ($request->query->has("target_groups")) {
            $groups = $userGroupRepository->findByIds($request->get("target_groups"));
        } else {
            $groups = $userGroupRepository->findGroups(
                $request->get("q", ""),
                $request->get("offset", 0),
                $request->get("count", 100),
                $request->get("project_id", 0),
            );

        }

        $groupsNormalized = $normalizer->normalize($groups->getQuery()->getResult(), "json", [
            "organization", "responsible"
        ]);

        $this->logInfo(LogActionType::GROUP_FIND);

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $groups->count()
            ],
            "data" => $groupsNormalized
        ]);
    }

    /**
     * @Route(methods={"POST"})
     * @param Request                $request
     * @param UserRepository         $userRepository
     * @param OrganizationRepository $organizationRepository
     * @param EntityManagerInterface $manager
     * @param PropertyValidator      $validator
     *
     * @return JsonResponse
     * @throws BadRequestException
     * @throws UnprocessableEntity
     */
    public function create(
        Request $request,
        UserRepository $userRepository,
        OrganizationRepository $organizationRepository,
        EntityManagerInterface $manager,
        PropertyValidator $validator
    )
    {

        $group = new UserGroup();
        $group->setName($request->get("name"));

        /* Здесь нет проверки разрешения создания группы и проверке Id организации, тут назначаем произвольно
           (только SuperAdmin имеет право создать любую группу в любую организацию)
           она (проверка) выполняется ниже перед сохранением группы в БД
        */
        if ($request->request->has("organization_id")) {
            $organization = $organizationRepository->find($request->get("organization_id", 0));

            if (!$organization instanceof Organization) {
                throw new UnprocessableEntity("Organization does not exist", "organization_does_not_exist");
            }

            $group->setOrganization($organization);
        } else {
            $group->setOrganization($this->getUser()->getOrganization());
        }

        // Этот блок-условие пока не трогаем в рамках задачи #48
        if ($request->request->has("responsible_id")) {
            $userTarget = $userRepository->find($request->get("responsible_id", 0));

            if (!$userTarget instanceof User) {
                throw new UnprocessableEntity("User not found.", "user_not_found");
            }

            $group->setTeamLeader($userTarget);
            $userTarget->setGroup($group);
        }

        $validator->validateEntity($group);

        $this->denyAccessUnlessGranted(GroupVoter::CREATE, $group);

        $manager->persist($group);
        $manager->flush();

        $this->logInfo(LogActionType::GROUP_CREATE, [
            "id" => $group->getId()
        ]);

        return $this->json([
            "id" => $group->getId()
        ], Response::HTTP_CREATED);
    }

    /**
     * @Route(
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"PATCH"}
     * )
     * @param int                    $id
     * @param Request                $request
     * @param UserRepository         $userRepository
     * @param UserGroupRepository    $userGroupRepository
     * @param EntityManagerInterface $manager
     *
     * @return Response
     * @throws NotFoundException
     * @throws UnprocessableEntity
     */
    public function edit(
        int $id,
        Request $request,
        UserRepository $userRepository,
        UserGroupRepository $userGroupRepository,
        EntityManagerInterface $manager
    ): Response
    {
        $group = $userGroupRepository->find($id);

        if (!$group instanceof UserGroup) {
            throw new NotFoundException("Group not found.", "group_not_found");
        }



        // Этот блок-условие пока не трогаем в рамках задачи #48
        if ($request->request->has("responsible_id") && $request->get("responsible_id") != 0) {
            $userTarget = $userRepository->find($request->get("responsible_id", 0));

            if (!$userTarget instanceof User) {
                throw new UnprocessableEntity("User not found.", "user_not_found");
            }

            $group->setTeamLeader($userTarget);
            $userTarget->setGroup($group);

        } else {

            if($group->getTeamLeader() instanceof User) {
                $userTarget = $userRepository->find($group->getTeamLeader());

                if ($userTarget instanceof User) {
                    $userTarget->setGroup(null);
                }
            }

            $group->setTeamLeader(null);
        }

        $group->setName($request->get("name"));

        $this->denyAccessUnlessGranted(GroupVoter::EDIT, $group, "You are not allowed to change the parameters of the group.");

        $manager->flush();

        $this->logInfo(LogActionType::GROUP_EDIT, [
            "id" => $id
        ]);

        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * @Route(
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"DELETE"}
     * )
     * @param string                 $id
     * @param UserGroupRepository    $groupRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function delete(string $id, UserGroupRepository $groupRepository, EntityManagerInterface $entityManager): Response
    {
        $group = $groupRepository->find($id);

        if (!$group instanceof UserGroup) {
            throw new NotFoundException("Group not found", "group_not_found");
        }

        $this->denyAccessUnlessGranted(GroupVoter::DELETE, $group); // Пропускаем через механизм разрешений

        $entityManager->remove($group);
        $entityManager->flush();

        $this->logInfo(LogActionType::GROUP_DELETE, [
            "id" => $id
        ]);

        return new Response("", Response::HTTP_NO_CONTENT);
    }


    /**
     * @Route(
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                 $id
     * @param UserGroupRepository $userGroupRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getById(int $id, UserGroupRepository $userGroupRepository, NormalizerInterface $normalizer): JsonResponse
    {
        $group = $userGroupRepository->find($id);

        if (!$group instanceof UserGroup) {
            throw new NotFoundException("Group not found..", "group_not_found");
        }

        $groupNormalized = $normalizer->normalize($group, "json", [
            "organization", "responsible"
        ]);

        $this->logInfo(LogActionType::GROUP_GETBYID, [
            "id" => $id
        ]);

        return $this->json($groupNormalized);
    }
}
