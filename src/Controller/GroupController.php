<?php

namespace App\Controller;

use App\Entity\UserGroup;
use App\Exception\Http\BadRequestException;
use App\Exception\Http\NotFoundException;
use App\Repository\UserGroupRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Class GroupController
 * @package App\Controller
 * @Route("/groups")
 */
class GroupController extends AbstractController
{
    /**
     * @Route(methods={"GET"})
     * @param UserGroupRepository $userGroupRepository
     * @param NormalizerInterface $normalizer
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function findGroups(UserGroupRepository $userGroupRepository, NormalizerInterface $normalizer)
    {
        $groups = $userGroupRepository->findAll();
        $groupsNormalized = $normalizer->normalize($groups, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "name",
                "teamLeader" => [
                    "id",
                    "firstName",
                    "lastName",
                    "middleName"
                ]
            ]
        ]);
        return $this->json($groupsNormalized);
    }

    /**
     * @Route(methods={"POST"})
     * @param Request $request
     * @param UserRepository $userRepository
     * @param EntityManagerInterface $manager
     * @param ValidatorInterface $validator
     * @return Response
     * @throws BadRequestException
     */
    public function post(
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $manager,
        ValidatorInterface $validator
    )
    {
        $group = new UserGroup();
        $group->setName($request->get("name"));
        $group->setTeamLeader($userRepository->find($request->get("team_leader_id", 0)));

        $errors = $validator->validate($group);

        if (count($errors) > 0) {
            /*
             * Uses a __toString method on the $errors variable which is a
             * ConstraintViolationList object. This gives us a nice string
             * for debugging.
             */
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
     * @return Response
     * @throws BadRequestException
     * @throws NotFoundException
     */
    public function put(
        int $id,
        Request $request,
        UserRepository $userRepository,
        UserGroupRepository $userGroupRepository,
        ValidatorInterface $validator,
        EntityManagerInterface $manager
    )
    {
        $group = $userGroupRepository->find($id);

        if (!$group instanceof UserGroup) {
            throw new NotFoundException("Group not found.", "group_not_found");
        }

        $group->setName($request->get("name"));
        $group->setTeamLeader($userRepository->find($request->get("team_leader_id", 0)));

        $errors = $validator->validate($group);

        if (count($errors) > 0) {
            /*
             * Uses a __toString method on the $errors variable which is a
             * ConstraintViolationList object. This gives us a nice string
             * for debugging.
             */
            $errorsString = (string) $errors;

            throw new BadRequestException($errorsString);
        }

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
            throw new NotFoundException("Group not found.", "group_not_found");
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
            throw new NotFoundException("Group not found.", "group_not_found");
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
                ]
            ]
        ]);
        return $this->json($groupNormalized);
    }
}
