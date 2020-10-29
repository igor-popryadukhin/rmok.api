<?php

namespace App\Controller;

use App\DBAL\RoleType;
use App\Entity\User;
use App\Entity\UserATEConfig;
use App\Entity\UserGroup;
use App\Entity\UserRole;
use App\Exception\Http\BadRequestException;
use App\Exception\Http\NotFoundException;
use App\Repository\UserGroupRepository;
use App\Repository\UserRepository;
use App\Repository\UserRoleRepository;
use DateTime;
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
 * Class UserController
 * @package App\Controller
 * @Route("/users")
 */
class UserController extends AbstractController
{
    /**
     * @Route(methods={"GET"})
     * @param Request $request
     * @param UserRepository $userRepository
     * @param NormalizerInterface $normalizer
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getUsers(Request $request, UserRepository $userRepository, NormalizerInterface $normalizer)
    {
        /** @var User $user */
        $user = $this->getUser();
        if ($user->getRole()->getId() == RoleType::R_LEADER_CC) {
            $users = $userRepository->findUsers(
                $request->get("q", ""),
               [RoleType::R_LEADER_GROUP, RoleType::R_OPERATOR],
                $request->get("offset", 0),
                $request->get("count", 100)
            );
        } else {
            $users = $userRepository->findUsers(
                $request->get("q", ""),
                $request->get("role", []),
                $request->get("offset", 0),
                $request->get("count", 100)
            );
        }
        $usersCount = $userRepository->getLastQueryCount();
        $usersNormalized = $normalizer->normalize($users, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "login",
                "email",
                "firstName",
                "lastName",
                "middleName",
                "project" => [
                    "id",
                    "name",
                    "comment"
                ],
                "role" => [
                  "id",
                  "name",
                  "attributes",
                ],
                "userpic",
                "createdAt"
            ],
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
            "count" => $usersCount,
            "items" => $usersNormalized
        ]);
    }


    /**
     * @Route(methods={"POST"})
     * @param Request $request
     * @param UserRoleRepository $userRoleRepository
     * @param UserGroupRepository $userGroupRepository
     * @param EntityManagerInterface $manager
     * @param ValidatorInterface $validator
     * @return Response
     * @throws BadRequestException
     */
    public function post(
        Request $request,
        UserRoleRepository $userRoleRepository,
        UserGroupRepository $userGroupRepository,
        EntityManagerInterface $manager,
        ValidatorInterface $validator
    )
    {
        $user = new User();
        $user->setLogin($request->get("login"));
        $user->setPassword($request->get("password"));
        $user->setFirstName($request->get("first_name"));
        $user->setLastName($request->get("last_name"));
        $user->setMiddleName($request->get("middle_name", null));
        $user->setEmail($request->get("email", null));
        $user->setPhone($request->get("phone", null));

        // Role
        $role = $userRoleRepository->find($request->get("role", "operator") ?? "operator");
        if (!$role instanceof UserRole) {
            throw new BadRequestException("Parameter role is not valid");
        }
        $user->setRole($role);

        // Group
        $group = $userGroupRepository->find($request->get("group_id", 0) ?? 0);
        if (!$group instanceof UserGroup) {
            throw new BadRequestException("Parameter group_id is not valid");
        }
        $user->setGroup($group);

        // ATE Config
        if ($request->request->has("ate_config")) {
            $config = $request->get("ate_config");
            $ATEConfig = new UserATEConfig();
            $ATEConfig->setDisplayName($config["display_name"]);
            $ATEConfig->setLogin($config["login"]);
            $ATEConfig->setPassword($config["password"]);
            $ATEConfig->setServer($config["server"]);
            $ATEConfig->setPort($config["port"]);
            $ATEConfig->setUser($user);
            $user->setAteConfig($ATEConfig);
        }

        $errors = $validator->validate($user);

        if (count($errors) > 0) {
            /*
             * Uses a __toString method on the $errors variable which is a
             * ConstraintViolationList object. This gives us a nice string
             * for debugging.
             */
            $errorsString = (string) $errors;

            throw new BadRequestException($errorsString);
        }


        $manager->persist($user);
        $manager->flush();

        return new Response("", Response::HTTP_CREATED);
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
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getById(
        int $id,
        UserRepository $userRepository,
        NormalizerInterface $normalizer
    )
    {
        $user = $userRepository->find($id);

        if (!$user instanceof User) {
            throw new NotFoundException("User not found.", "user_not_found");
        }

        $userNormalized = $normalizer->normalize($user, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "login",
                "email",
                "phone",
                "firstName",
                "lastName",
                "middleName",
                "project" => [
                    "id",
                    "name",
                    "comment"
                ],
                "role" => [
                    "id",
                    "name",
                    "attributes",
                ],
                "group" => [
                    "id",
                    "name"
                ],
                "userpic",
                "createdAt"
            ],
            AbstractNormalizer::CALLBACKS => [
                "createdAt" => function ($inner) {
                    if ($inner instanceof DateTime) {
                        return $inner->getTimestamp();
                    }
                    return $inner;
                }
            ]
        ]);
        return $this->json($userNormalized);
    }

}
