<?php

namespace Src\Controller\App;

use Src\Entity\Project;
use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\Entity\Organization;
use Src\Entity\User;
use Src\Entity\ProjectIntegrationSettings;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\NotFoundException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Repository\OrganizationRepository;
use Src\Repository\ProjectIntegrationSettingsRepository;
use Src\Repository\ProjectRepository;
use Src\Security\Voter\GroupVoter;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class ProjectIntegrationSettingsController
 *
 * @package Src\Controller\App
 * @Route("/configurations")
 */
class ProjectIntegrationSettingsController extends AbstractController
{
    /**
     * * @Route(
     *     path="/projectintegration",
     *     methods={"GET"}
     * )
     * @param Request             $request
     * @param ProjectIntegrationSettingsRepository $projectIntegrationSettingsRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function find(
        Request $request,
        ProjectIntegrationSettingsRepository $projectIntegrationSettingsRepository,
        NormalizerInterface $normalizer
    ): JsonResponse
    {

            $profiles = $projectIntegrationSettingsRepository->findProfiles(
                $request->get("q", ""),
                $request->get("offset", 0),
                $request->get("count", 100),
            );



        /*$profilesNormalized = $normalizer->normalize($profiles->getQuery()->getResult(), "json", [
            "organization", "responsible"
        ]);*/

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $profiles->count()
            ],
            "data" => $profiles
        ]);
    }

    /**
     * * @Route(
     *     path="/projectintegration",
     *     methods={"POST"}
     * )
     * @param Request                $request
     * @param ProjectRepository      $projectRepository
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
        ProjectRepository $projectRepository,
        OrganizationRepository $organizationRepository,
        EntityManagerInterface $manager,
        PropertyValidator $validator
    )
    {

        $profile = new ProjectIntegrationSettings();
        $profile->setName($request->get("name"));


        if ($request->request->has("organization_id")) {
            $organization = $organizationRepository->find($request->get("organization_id", 0));

            if (!$organization instanceof Organization) {
                throw new UnprocessableEntity("Organization does not exist", "organization_does_not_exist");
            }

            $profile->setOrganization($organization);
        } else {
            $profile->setOrganization($this->getUser()->getOrganization());
        }

        if ($request->request->has("main_project_id")) {
            $project = $projectRepository->find($request->get("main_project_id", 0));
            if (!$project instanceof Project) {
                throw new UnprocessableEntity("Project does not exist", "project_does_not_exist");
            }

            $profile->setMainProject($project);
        }

        if ($request->request->has("half_project_id")) {
            $project = $projectRepository->find($request->get("half_project_id", 0));
            if (!$project instanceof Project) {
                throw new UnprocessableEntity("Project does not exist", "project_does_not_exist");
            }

            $profile->setHalfProject($project);
        }

        if ($request->request->has("cross_project_id")) {
            $project = $projectRepository->find($request->get("cross_project_id", 0));
            if (!$project instanceof Project) {
                throw new UnprocessableEntity("Project does not exist", "project_does_not_exist");
            }

            $profile->setCrossProject($project);
        }

        if ($request->request->has("half_cross_project_id")) {
            $project = $projectRepository->find($request->get("half_cross_project_id", 0));
            if (!$project instanceof Project) {
                throw new UnprocessableEntity("Project does not exist", "project_does_not_exist");
            }

            $profile->setHalfCrossProject($project);
        }

        if ($request->request->has("half_cross_tag")) {
            $profile->setHalfCrossTag($request->get("half_cross_tag", 0));
        }

        if ($request->request->has("half_tag")) {
            $profile->setHalfTag($request->get("half_tag", 0));
        }

        if ($request->request->has("cross_tag")) {
            $profile->setCrossTag($request->get("cross_tag", 0));
        }

        if ($request->request->has("main_tag")) {
            $profile->setMainTag($request->get("main_tag", 0));
        }

        if ($request->request->has("external_project_id")) {
            $profile->setExternalProjectId($request->get("external_project_id", 0));
        }

        //$validator->validateEntity($profile);

       // $this->denyAccessUnlessGranted(GroupVoter::CREATE, $profile);

        $manager->persist($profile);
        $manager->flush();

        return $this->json([
            "id" => $profile->getId()
        ], Response::HTTP_CREATED);
    }

    /**
     * @Route(
     *     path="/projectintegration/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"PATCH"}
     * )
     * @param int                    $id
     * @param Request                $request
     * @param ProjectIntegrationSettingsRepository $projectIntegrationSettingsRepository
     * @param ProjectRepository      $projectRepository
     * @param OrganizationRepository $organizationRepository
     * @param EntityManagerInterface $manager
     *
     * @return Response
     * @throws NotFoundException
     * @throws UnprocessableEntity
     */
    public function edit(
        int $id,
        Request $request,
        ProjectRepository $projectRepository,
        OrganizationRepository $organizationRepository,
        ProjectIntegrationSettingsRepository $projectIntegrationSettingsRepository,
        EntityManagerInterface $manager
    ): Response
    {
        $profile = $projectIntegrationSettingsRepository->find($id);

        if (!$profile instanceof ProjectIntegrationSettings) {
            throw new NotFoundException(" not found.", "profile_not_found");
        }



        $profile->setName($request->get("name"));


        if ($request->request->has("organization_id")) {
            $organization = $organizationRepository->find($request->get("organization_id", 0));

            if (!$organization instanceof Organization) {
                throw new UnprocessableEntity("Organization does not exist", "organization_does_not_exist");
            }

            $profile->setOrganization($organization);
        } else {
            $profile->setOrganization($this->getUser()->getOrganization());
        }

        if ($request->request->has("main_project_id")) {
            $project = $projectRepository->find($request->get("main_project_id", 0));
            if (!$project instanceof Project) {
                throw new UnprocessableEntity("Project does not exist", "project_does_not_exist");
            }

            $profile->setMainProject($project);
        }

        if ($request->request->has("half_project_id")) {
            $project = $projectRepository->find($request->get("half_project_id", 0));
            if (!$project instanceof Project) {
                throw new UnprocessableEntity("Project does not exist", "project_does_not_exist");
            }

            $profile->setHalfProject($project);
        }

        if ($request->request->has("cross_project_id")) {
            $project = $projectRepository->find($request->get("cross_project_id", 0));
            if (!$project instanceof Project) {
                throw new UnprocessableEntity("Project does not exist", "project_does_not_exist");
            }

            $profile->setCrossProject($project);
        }

        if ($request->request->has("half_cross_project_id")) {
            $project = $projectRepository->find($request->get("half_cross_project_id", 0));
            if (!$project instanceof Project) {
                throw new UnprocessableEntity("Project does not exist", "project_does_not_exist");
            }

            $profile->setHalfCrossProject($project);
        }

        if ($request->request->has("half_cross_tag")) {
            $profile->setHalfCrossTag($request->get("half_cross_tag", 0));
        }

        if ($request->request->has("half_tag")) {
            $profile->setHalfTag($request->get("half_tag", 0));
        }

        if ($request->request->has("cross_tag")) {
            $profile->setCrossTag($request->get("cross_tag", 0));
        }

        if ($request->request->has("main_tag")) {
            $profile->setMainTag($request->get("main_tag", 0));
        }

        if ($request->request->has("external_project_id")) {
            $profile->setExternalProjectId($request->get("external_project_id", 0));
        }

        //$validator->validateEntity($profile);

        // $this->denyAccessUnlessGranted(GroupVoter::CREATE, $profile);


        $manager->flush();

        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * @Route(
     *     path="/projectintegration/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"DELETE"}
     * )
     * @param string                 $id
     * @param ProjectIntegrationSettingsRepository $projectIntegrationSettingsRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function delete(string $id,
                           ProjectIntegrationSettingsRepository $projectIntegrationSettingsRepository,
                           EntityManagerInterface $entityManager
    ): Response
    {
        $profile = $projectIntegrationSettingsRepository->find($id);

        if (!$profile instanceof ProjectIntegrationSettings) {
            throw new NotFoundException(" not found..", "profile_not_found");
        }

        //$this->denyAccessUnlessGranted(GroupVoter::DELETE, $profile); // Пропускаем через механизм разрешений

        $entityManager->remove($profile);
        $entityManager->flush();

        return new Response("", Response::HTTP_NO_CONTENT);
    }


    /**
     * @Route(
     *     path="/projectintegration/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int                 $id
     * @param ProjectIntegrationSettingsRepository $projectIntegrationSettingsRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getById(
        int $id,
        ProjectIntegrationSettingsRepository $projectIntegrationSettingsRepository,
        NormalizerInterface $normalizer
    ): JsonResponse
    {
        $profile = $projectIntegrationSettingsRepository->find($id);

        if (!$profile instanceof ProjectIntegrationSettings) {
            throw new NotFoundException(" not found..", "profile_not_found");
        }

        $profileNormalized = $normalizer->normalize($profile, "json", [

        ]);

        return $this->json($profileNormalized);
    }


    /**
     * @Route(
     *     path="/projectintegration/{id}/active/{state}",
     *     methods={"GET"}
     * )
     * @param int                          $id
     * @param int                          $state
     * @param ProjectIntegrationSettingsRepository $projectIntegrationSettingsRepository
     * @param EntityManagerInterface       $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function setActive(
        int                          $id,
        int                          $state,
        ProjectIntegrationSettingsRepository $projectIntegrationSettingsRepository,
        EntityManagerInterface       $entityManager
    ): Response
    {
        $integrations = $projectIntegrationSettingsRepository->find($id);

        if (!$integrations instanceof ProjectIntegrationSettings) {
            throw new NotFoundException("The requested integration was not found.");
        }

        $integrations->setActive((boolean)$state);
        $entityManager->flush();

        return new Response("", Response::HTTP_OK);
    }
}
