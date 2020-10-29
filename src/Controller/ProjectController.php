<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\User;
use App\Repository\OrganizationRepository;
use App\Repository\ProjectRepository;
use DateTime;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class ProjectController
 * @package App\Controller
 * @Route("/projects")
 */
class ProjectController extends AbstractController
{
    /**
     * @Route(methods={"GET"})
     * @param Request $request
     * @param ProjectRepository $projectRepository
     * @param NormalizerInterface $normalizer
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function findProjects(Request $request, ProjectRepository $projectRepository, NormalizerInterface $normalizer)
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($user->getRole()->isAdmin()) {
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
        } else {
            $projects = $projectRepository->findByUserId(
                $user->getId(),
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
     * @Route(methods={"POST"})
     * @param Request $request
     * @param OrganizationRepository $organizationRepository
     * @return void
     */
    public function post(Request $request, OrganizationRepository $organizationRepository)
    {
        $project = new Project();
        $project->setName($request->get("name"));
        $project->setOrganization($organizationRepository->find($request->get("organization_id", 0)));
        $project->setOwner($organizationRepository->find($request->get("organization_id", 0)));
    }
}
