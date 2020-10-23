<?php

namespace App\Controller;

use App\Entity\Organization;
use App\Entity\OrganizationEmail;
use App\Entity\OrganizationPhone;
use App\Entity\OrganizationTag;
use App\Exception\Http\NotFoundException;
use App\Repository\OrganizationRepository;
use App\Repository\OrganizationTagRepository;
use App\Repository\UserRepository;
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

/**
 * Class OrganizationController
 * @package App\Controller
 * @Route("/organizations")
 */
class OrganizationController extends AbstractController
{
    /**
     * @Route(methods={"GET"})
     * @param Request $request
     * @param OrganizationRepository $organizationRepository
     * @param NormalizerInterface $normalizer
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function find(
        Request $request,
        OrganizationRepository $organizationRepository,
        NormalizerInterface $normalizer
    )
    {

        $organizations = $organizationRepository->findOrganizations(
            $request->get("q", ""),
            [],
            $request->get("offset", 0),
            $request->get("count", 100)
        );
        $lastQueryCount = $organizationRepository->getLastQueryCount();
        $organizationsNormalized = $normalizer->normalize($organizations, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "name",
                "cpp",
                "inn",
                "sphereActivity",
                "site",
                "responsible" => [
                    "id",
                    "firstName",
                    "lastName"
                ]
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
            "count" => $lastQueryCount,
            "items" => $organizationsNormalized
        ]);
    }

    /**
     * @Route(
     *     methods={"POST"}
     * )
     * @param Request $request
     * @param UserRepository $userRepository
     * @param OrganizationTagRepository $organizationTagRepository
     * @param EntityManagerInterface $manager
     * @return Response
     */
    public function post(
        Request $request,
        UserRepository $userRepository,
        OrganizationTagRepository $organizationTagRepository,
        EntityManagerInterface $manager
    )
    {
        $organization = new Organization();
        $organization->setName($request->get("name"));
        $organization->setInn($request->get("inn", null));
        $organization->setCpp($request->get("cpp", null));
        $organization->setSphereActivity($request->get("sphere_activity", null));
        $organization->setSite($request->get("site", null));
        $organization->setResponsible($userRepository->find($request->get("responsible", 0)));

        // Tags
        foreach ($request->get("tags", []) as $item) {
            if (is_numeric($item)) {
                $tag = $organizationTagRepository->find($item);
                $manager->persist($tag);
            } else {
                $tag = new OrganizationTag();
                $tag->setName($item);
            }

            if ($tag instanceof OrganizationTag) {
                $organization->addTag($tag);
                $tag->setOrganization($organization);
            }
        }

        // Emails
        foreach ($request->get("emails", []) as $item) {
            $email = new OrganizationEmail($item["value"], $item["label"], $organization);
            $organization->addEmail($email);
        }

        // Phones
        foreach ($request->get("phones", []) as $item) {
            $phone = new OrganizationPhone(trim($item["value"]), trim($item["label"]), $organization);
            $organization->addPhone($phone);
        }

        $manager->persist($organization);
        $manager->flush();

        return new Response("", Response::HTTP_CREATED);
    }

    /**
     * @Route(
     *     path="/{id}",
     *     methods={"DELETE"}
     *     )
     * @param int $id
     * @param OrganizationRepository $organizationRepository
     * @param EntityManagerInterface $manager
     * @return Response
     * @throws NotFoundException
     */
    public function delete(
        int $id,
        OrganizationRepository $organizationRepository,
        EntityManagerInterface $manager
    )
    {
        $organization = $organizationRepository->find($id);

        if (!$organization instanceof Organization) {
            throw new NotFoundException("Organization not found.");
        }

        $manager->remove($organization);
        $manager->flush();
        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * @Route(
     *     path="/tags",
     *     methods={"GET"}
     * )
     * @param OrganizationTagRepository $organizationTagRepository
     * @param NormalizerInterface $normalizer
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getTags(
        OrganizationTagRepository $organizationTagRepository,
        NormalizerInterface $normalizer
    )
    {
        $tags = $organizationTagRepository->findAll();

        $tagsNormalized = $normalizer->normalize($tags, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "name"
            ]
        ]);

        return $this->json($tagsNormalized);
    }
}
