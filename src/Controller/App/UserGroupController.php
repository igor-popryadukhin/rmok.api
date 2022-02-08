<?php

namespace App\Controller\App;

use Doctrine\ORM\EntityManagerInterface;
use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\DBAL\LogActionType;
use App\Entity\Organization;
use App\Entity\User;
use App\Entity\UserGroup;
use App\Exception\Http\BadRequestException;
use App\Exception\Http\NotFoundException;
use App\Exception\Http\UnprocessableEntity;
use App\Repository\OrganizationRepository;
use App\Repository\UserGroupRepository;
use App\Repository\UserRepository;
use App\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class UserGroupController
 *
 * @package App\Controller\App
 * @Route("/groups")
 */
class UserGroupController extends AbstractController
{
    /**
     * Возвращает список групп пользователей.
     *
     * @Route(methods={"GET"})
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return JsonResponse
     */
    public function find(
        Request    $request,
        CommandBus $commandBus
    ): JsonResponse
    {
        return $this->json($commandBus
            ->get("UserGroupGet")
            ->setup(new Input($request->query->all()))
            ->validate()
            ->handle()
            ->getData()
        );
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
            // $userTarget->setGroups($group);
        }

        $validator->validateEntity($group);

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
            // $userTarget->setGroups($group);

        } else {

            if($group->getTeamLeader() instanceof User) {
                $userTarget = $userRepository->find($group->getTeamLeader());

                if ($userTarget instanceof User) {
//                    $userTarget->setGroups(null);
                }
            }

            $group->setTeamLeader(null);
        }

        $group->setName($request->get("name"));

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
