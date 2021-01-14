<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\DBAL\RoleType;
use Src\Entity\Organization;
use Src\Entity\Project;
use Src\Entity\User;
use Src\Entity\UserGroup;
use Src\Entity\UserPBXConfig;
use Src\Entity\UserRole;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\NotFoundException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Repository\OrganizationRepository;
use Src\Repository\ProjectRepository;
use Src\Repository\UserGroupRepository;
use Src\Repository\UserRepository;
use Src\Repository\UserRoleRepository;
use Src\Validator\PropertyValidator\Constraints\UserScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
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
 * Class UserController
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
	 * @param User $currentUser
	 * @param UserRole $currentUserRole
	 * @return JsonResponse
	 * @throws ExceptionInterface
	 */
    public function getUsers(
    	Request $request,
		UserRepository $userRepository,
		NormalizerInterface $normalizer,
		UserRole $currentUserRole
	)
    {
		$currentUser = $this->getUser();
        if ($currentUserRole->isLeaderCC()) {
        	$users = $userRepository->findUsers(
                $request->get("q", ""),
				RoleType::strToArray($request->get("roles", "")),
				$request->get("group_id", 0),
				$currentUser->getOrganization()->getId(),
				$request->get("project_id", 0),
                $request->get("offset", 0),
                $request->get("count", 100)
            );
        } else if ($currentUserRole->isTeamLeader()) {
			$users = $userRepository->findUsers(
				$request->get("q", ""),
				RoleType::strToArray($request->get("roles", "")),
				$currentUser->getGroup()->getId(),
				$currentUser->getOrganization()->getId(),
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
        $usersCount = $userRepository->getLastQueryCount();
        $usersNormalized = $normalizer->normalize($users, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "login",
                "email",
                "firstName",
                "lastName",
                "middleName",
				"group" => ["id", "name"],
				"organization" => ["id", "name"],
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
	 * @param OrganizationRepository $organizationRepository
	 * @param EntityManagerInterface $manager
	 * @param ValidatorInterface $validator
	 * @param PropertyValidator $propertyValidator
	 * @param TranslatorInterface $translator
	 * @param UserRole $role
	 * @return Response
	 * @throws BadRequestException
	 * @throws UnprocessableEntity
	 */
    public function post(
        Request $request,
        UserRoleRepository $userRoleRepository,
        UserGroupRepository $userGroupRepository,
        OrganizationRepository $organizationRepository,
        EntityManagerInterface $manager,
        ValidatorInterface $validator,
        PropertyValidator $propertyValidator,
        TranslatorInterface $translator,
        UserRole $role
    ): Response
	{
		$propertyValidator->validate($request->request->all(), UserScheme::class, null, true);

		/** @var User $currentUser */
        $currentUser = $this->getUser();

        $user = new User();
        $user->setLogin($request->get("login"));
        $user->setPassword(password_hash($request->get("password"), PASSWORD_BCRYPT));
        $user->setFirstName($request->get("first_name"));
        $user->setLastName($request->get("last_name"));
        $user->setMiddleName($request->get("middle_name", null));
        $user->setEmail($request->get("email", null));
        $user->setPhone($request->get("phone", null));

        // Role
        $user->setRole($userRoleRepository->find($request->get("role", "operator") ?? "operator"));

        // Group
        $user->setGroup($userGroupRepository->find($request->get("group_id", 0)));

        // Organization
        if ($role->isAdmin()) {
            $user->setOrganization($organizationRepository->find($request->get("organization_id", 0)));
        } elseif ($role->isLeaderCC()) {
            if (!$currentUser->getOrganization() instanceof Organization) {
                throw new UnprocessableEntity($translator->trans("The server understood the request, but it turned out that the user did not belong to any organization.", [], null, $request->getLocale()), "organization_not_assigned");
            }
            $user->setOrganization($currentUser->getOrganization());
        }

        // PBX Config
        if ($request->request->has("pbx_config")) {
            $config = $request->get("pbx_config");
            $ATEConfig = new UserPBXConfig();
            $ATEConfig->setDisplayName($config["display_name"]);
            $ATEConfig->setLogin($config["login"]);
            $ATEConfig->setPassword($config["password"]);
            $ATEConfig->setServer($config["server"]);
            $ATEConfig->setPort($config["port"]);
            $ATEConfig->setUser($user);
            $user->setPbxConfig($ATEConfig);
        }

        $errors = $validator->validate($user);

        if (count($errors) > 0) {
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
	 *     methods={"PUT"}
	 *     )
	 * @param int $id
	 * @param Request $request
	 * @param UserRepository $userRepository
	 * @param UserRoleRepository $userRoleRepository
	 * @param UserGroupRepository $userGroupRepository
	 * @param EntityManagerInterface $manager
	 * @param ValidatorInterface $validator
	 * @param TranslatorInterface $translator
	 * @param PropertyValidator $requestValidator
	 * @return Response
	 * @throws BadRequestException
	 * @throws NotFoundException
	 */
    public function put(
        int $id,
        Request $request,
        UserRepository $userRepository,
        UserRoleRepository $userRoleRepository,
        UserGroupRepository $userGroupRepository,
        EntityManagerInterface $manager,
        ValidatorInterface $validator,
        TranslatorInterface $translator,
		PropertyValidator $requestValidator
    )
    {
		$requestValidator->validate($request->request->all(), UserScheme::class, ["Default", "put"],true);
        $user = $userRepository->find($id);

        if (!$user instanceof User) {
            throw new NotFoundException($translator->trans("User not found."), "user_not_found");
        }

        $user->setLogin($request->get("login"));

        if ($request->request->has("password")) {
        	if (!empty($request->get("password"))) {
				$requestValidator->validateProperty($request->request->all(), "password", null,  false);
				$user->setPassword(password_hash($request->get("password"), PASSWORD_BCRYPT));
			}
        }

        $user->setFirstName($request->get("first_name"));
        $user->setLastName($request->get("last_name"));
        $user->setMiddleName($request->get("middle_name", null));
        $user->setEmail($request->get("email", null));

        $user->setPhone($request->get("phone", null));

        // Role
        $role = $userRoleRepository->find($request->get("role", "operator") ?? "operator");
        $user->setRole($role);

        // Group
        $group = $userGroupRepository->find($request->get("group_id", 0) ?? 0);
        $user->setGroup($group);

        // PBX Config
        if ($request->request->has("pbx_config")) {
			// $requestValidator->validate($request->get("pbx_config"), PBXConfigScheme::class, true);
            $config = $request->get("pbx_config");

            $PBXConfig = $user->getPbxConfig() ?? new UserPBXConfig();
            $PBXConfig->setDisplayName($config["display_name"]);
            $PBXConfig->setLogin($config["login"]);
            $PBXConfig->setPassword($config["password"]);
            $PBXConfig->setServer($config["server"]);
            $PBXConfig->setPort($config["port"]);
            $PBXConfig->setUser($user);

            $user->setPbxConfig($PBXConfig);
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

        $manager->flush();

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
                "createdAt"
            ],
            AbstractNormalizer::CALLBACKS => [
                "createdAt" => function ($inner) {
                    if ($inner instanceof DateTime) {
                        return $inner->getTimestamp();
                    }
                    return $inner;
                },

				"teamLeader" => function ($inner, $outer)
				{
					if ($outer instanceof UserGroup) {
						if ($inner instanceof User) {
							return [
								"id" 			=> $inner->getId(),
								"firstName" 	=> $inner->getFirstName(),
								"lastName" 		=> $inner->getLastName(),
								"middleName" 	=> $inner->getMiddleName()
							];
						}
					}
					return $inner;
				},

				"responsible" => function ($inner, $outer)
				{
					if ($outer instanceof Organization) {
						if ($inner instanceof User) {
							return [
								"id" 			=> $inner->getId(),
								"login"			=> $inner->getLogin(),
								"email"			=> $inner->getEmail(),
								"phone"			=> $inner->getPhone(),
								"firstName" 	=> $inner->getFirstName(),
								"lastName" 		=> $inner->getLastName(),
								"middleName" 	=> $inner->getMiddleName(),
								"userpic"	 	=> $inner->getUserpic(),
								"createdAt" 	=> $inner->getCreatedAt()->getTimestamp(),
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
			throw new NotFoundException($translator->trans("The project was not found.", [], null, $request->getLocale()), "project_not_found");
		}

		$user = $userRepository->find($user_id);

		if (!$user instanceof User) {
			throw new NotFoundException($translator->trans("User not found.", [], null, $request->getLocale()), "user_not_found");
		}

		$user->setProject($project);

		$manager->flush();

		return new Response("", Response::HTTP_NO_CONTENT);
	}
}
