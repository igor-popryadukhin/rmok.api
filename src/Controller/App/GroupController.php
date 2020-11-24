<?php

namespace Src\Controller\App;

use Doctrine\ORM\EntityManagerInterface;
use Src\DBAL\RoleType;
use Src\Entity\Organization;
use Src\Entity\User;
use Src\Entity\UserGroup;
use Src\Entity\UserRole;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ForbiddenException;
use Src\Exception\Http\NotFoundException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Repository\OrganizationRepository;
use Src\Repository\UserGroupRepository;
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
 * Class GroupController
 * @package Src\Controller\App
 * @Route("/groups")
 */
class GroupController extends AbstractController
{
    /**
     * @Route(methods={"GET"})
     * @param Request $request
     * @param UserGroupRepository $userGroupRepository
     * @param NormalizerInterface $normalizer
     * @param UserRole $role
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function findGroups(
        Request $request,
        UserGroupRepository $userGroupRepository,
        NormalizerInterface $normalizer,
        UserRole $role
    )
    {
        /** @var User $user */
        $user = $this->getUser();
        $organization = $user->getOrganization();

        if ($role->isAdmin()) {
            $groups = $userGroupRepository->findGroups(
                $request->get("q", ""),
                $request->get("organization_id", 0),
                $request->get("offset", 0),
                $request->get("count", 100)
            );
        } else {
            $groups = $userGroupRepository->findGroups(
              $request->get("q", ""),
              $organization->getId(),
              $request->get("offset", 0),
              $request->get("count", 100)
            );
        }

        $groupsNormalized = $normalizer->normalize($groups, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "name",
                "teamLeader" => [
                    "id",
                    "firstName",
                    "lastName",
                    "middleName"
                ],
                "organization" => [
                    "id",
                    "name"
                ]
            ]
        ]);
        return $this->json($groupsNormalized);
    }

    /**
     * @Route(methods={"POST"})
     * @param Request $request
     * @param UserRepository $userRepository
     * @param OrganizationRepository $organizationRepository
     * @param EntityManagerInterface $manager
     * @param ValidatorInterface $validator
     * @param TranslatorInterface $translator
     * @return Response
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws UnprocessableEntity
     */
    public function post(
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $manager,
        ValidatorInterface $validator,
        TranslatorInterface $translator
    )
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($user->getRole()->isOperator() or $user->getRole()->isLeaderGroup()) {
            throw new ForbiddenException($translator->trans("You are prohibited from performing this operation.", [], null, $request->getLocale()));
        }

        $organization = $user->getOrganization();

        if (!$organization instanceof Organization) {
            throw new UnprocessableEntity($translator->trans("The server understood the request, but it turned out that the user did not belong to any organization.", [], null, $request->getLocale()), "organization_not_assigned");
        }

        $group = new UserGroup();
        $group->setName($request->get("name"));
        $group->setTeamLeader($userRepository->find($request->get("team_leader_id", 0)));
        $group->setOrganization($organization);

        $errors = $validator->validate($group);

        if (count($errors) > 0) {
            $errorsString = (string) $errors;
            throw new BadRequestException($errorsString);
        }

        $manager->persist($group);
        $manager->flush();

        return new Response("", Response::HTTP_CREATED);
    }

    /**
     * @Route(
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"PUT"}
     * )
     * @param int $id
     * @param Request $request
     * @param UserRepository $userRepository
     * @param UserGroupRepository $userGroupRepository
     * @param ValidatorInterface $validator
     * @param EntityManagerInterface $manager
     * @param TranslatorInterface $translator
     * @return Response
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function put(
        int $id,
        Request $request,
        UserRepository $userRepository,
        UserGroupRepository $userGroupRepository,
        ValidatorInterface $validator,
        EntityManagerInterface $manager,
        TranslatorInterface $translator
    )
    {
        /** @var User $user */
        $user = $this->getUser();

        $group = $userGroupRepository->find($id);

        if (!$group instanceof UserGroup) {
            throw new NotFoundException($translator->trans("Group not found."), "group_not_found");
        }


        if (!in_array($user->getRole()->getId(), [RoleType::R_ADMIN, RoleType::R_LEADER_CC])) {
            throw new ForbiddenException($translator->trans("You are prohibited from performing this operation.", [], null, $request->getLocale()));
        }

        $group->setName($request->get("name"));
        $group->setTeamLeader($userRepository->find($request->get("team_leader_id", 0)));

        $manager->flush();

        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * @Route(
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"DELETE"}
     * )
     * @param string $id
     * @param UserGroupRepository $groupRepository
     * @param NormalizerInterface $normalizer
     * @return Response
     * @throws NotFoundException
     */
    public function delete(string $id, UserGroupRepository $groupRepository, NormalizerInterface $normalizer)
    {
        $group = $groupRepository->find($id);

        if (!$group instanceof UserGroup) {
            throw new NotFoundException("Group not found..", "group_not_found");
        }

        return new Response("", Response::HTTP_NO_CONTENT);
    }


    /**
     * @Route(
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int $id
     * @param UserGroupRepository $userGroupRepository
     * @param NormalizerInterface $normalizer
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getById(int $id, UserGroupRepository $userGroupRepository, NormalizerInterface $normalizer)
    {
        $group = $userGroupRepository->find($id);

        if (!$group instanceof UserGroup) {
            throw new NotFoundException("Group not found..", "group_not_found");
        }

        $groupNormalized = $normalizer->normalize($group, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "name",
                "teamLeader" => [
                    "id",
                    "firstName",
                    "lastName",
                    "middleName"
                ],
				"organization" => [
					"id",
					"name"
				]
            ]
        ]);
        return $this->json($groupNormalized);
    }
}
