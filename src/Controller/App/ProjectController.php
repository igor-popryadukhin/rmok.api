<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Src\Entity\Project;
use Src\Entity\StatusGroup;
use Src\Entity\User;
use Src\Entity\UserRole;
use Src\Exception\Http\NotFoundException;
use Src\Repository\OrganizationRepository;
use Src\Repository\ProjectRepository;
use Src\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class ProjectController
 * @package Src\Controller\App
 * @Route("/projects")
 */
class ProjectController extends AbstractController
{
	/**
	 * @Route(methods={"GET"})
	 * @param Request $request
	 * @param ProjectRepository $projectRepository
	 * @param NormalizerInterface $normalizer
	 * @param User $currentUser
	 * @param UserRole $currentUserRole
	 * @return JsonResponse
	 * @throws ExceptionInterface
	 */
    public function findProjects(
    	Request $request,
		ProjectRepository $projectRepository,
		NormalizerInterface $normalizer,
		User $currentUser,
		UserRole $currentUserRole
	)
    {

        if ($currentUserRole->isAdmin()) {
            $projects = $projectRepository->findProjects(
                $request->get("q", ""),
                $request->get("organization_id", 0),
                $request->get("offset", 0),
                $request->get("count", 100),
            );
            $attributes = [
                "id",
                "name",
                "owner" => ["id", "firstName", "lastName", "middleName"],
                "organization" => ["id", "name"],
                "comment",
                "createdAt"
            ];
        } else if ($currentUserRole->isLeaderCC()) {
			$projects = $projectRepository->findProjects(
				$request->get("q", ""),
				$currentUser->getOrganization()->getId(),
				$request->get("offset", 0),
				$request->get("count", 100),
			);
			$attributes = [
				"id",
				"name",
				"owner" => ["id", "firstName", "lastName", "middleName"],
				"comment",
				"createdAt"
			];
		} else {
            $projects = $projectRepository->findByUserId(
                $currentUser->getId(),
                $request->get("offset", 0),
                $request->get("count", 100),
            );
            $attributes = [
                "id",
                "name",
                "owner" => ["id", "firstName", "lastName", "middleName"],
                "comment",
                "createdAt"
            ];
        }

        $projectsNormalized = $normalizer->normalize($projects, "json", [
            // Each role has its own set of attributes
            AbstractNormalizer::ATTRIBUTES => $attributes,
            AbstractNormalizer::CALLBACKS => [
                "createdAt" => function ($inner) {
                    if ($inner instanceof DateTime) { return $inner->getTimestamp();} return $inner;
                }
            ]
        ]);
        return $this->json([
            "count" => $projectRepository->getLastQueryCount(),
            "items" => $projectsNormalized,
        ]);
    }


	/**
	 * Get current user's project
	 *
	 * @Route(
	 *     path="/current",
	 *     methods={"GET"}
	 * )
	 * @param Request $request
	 * @param User $user
	 * @param NormalizerInterface $normalizer
	 * @param TranslatorInterface $translator
	 * @return JsonResponse
	 * @throws ExceptionInterface
	 * @throws NotFoundException
	 */
	public function myProject(
		Request $request,
		User $user,
		NormalizerInterface $normalizer,
		TranslatorInterface $translator
	)
	{
		$project = $user->getProject();

		if (!$project instanceof Project) {
			throw new NotFoundException($translator->trans("The project was not found.", [], null, $request->getLocale()));
		}

		$projectNormalized = $normalizer->normalize($project, "json", [
			// Each role has its own set of attributes
			AbstractNormalizer::ATTRIBUTES => [
				"id",
				"name",
				"comment",
				"statuses" => [
					"id",
					"name",
					"group" => [
						"id",
						"name",
						"color",
					]
				],
				"createdAt"
			],
			AbstractNormalizer::CALLBACKS => [
				"statuses" => function ($group) {
					/** @var ArrayCollection $group */
					return $group->map(function ($group) {
						/** @var StatusGroup $group */
						return [
							"id" => $group->getId(),
							"name" => $group->getName(),
							"color" => $group->getColor(),
							"items" => $group->getStatuses(),
						];
					});
				},

				"createdAt" => function ($inner) {
					if ($inner instanceof DateTime) { return $inner->getTimestamp();} return $inner;
				}
			]
		]);

		return $this->json($projectNormalized);
	}


	/**
	 * @Route(methods={"POST"})
	 * @param Request $request
	 * @param OrganizationRepository $organizationRepository
	 * @param UserRepository $userRepository
	 * @return void
	 */
    public function post(
    	Request $request,
		OrganizationRepository $organizationRepository,
		UserRepository $userRepository
	)
    {
        $project = new Project();
        $project->setName($request->get("name"));
        $project->setOrganization($organizationRepository->find($request->get("organization_id", 0)));

        $users = new ArrayCollection();
        foreach ($request->get("users", []) as $value) {
			$user = $userRepository->find($value);
			$users->add($user);
		}
        $project->setUsers($users);

        $statuses = new ArrayCollection();
		foreach ($request->get("statuses", []) as $item) {
			$statuses->add();
		}
        $project->setStatuses($users);
    }
}
