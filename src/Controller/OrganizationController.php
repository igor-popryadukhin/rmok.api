<?php

namespace App\Controller;

use App\Entity\Organization;
use App\Entity\OrganizationEmail;
use App\Entity\OrganizationPhone;
use App\Entity\OrganizationTag;
use App\Entity\User;
use App\Exception\Http\BadRequestException;
use App\Exception\Http\NotFoundException;
use App\Repository\OrganizationEmailRepository;
use App\Repository\OrganizationPhoneRepository;
use App\Repository\OrganizationRepository;
use App\Repository\OrganizationTagRepository;
use App\Repository\UserRepository;
use App\Service\LibPhoneNumber;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\PhoneNumberFormat;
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
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"GET"}
     *     )
     * @param int $id
     * @param OrganizationRepository $organizationRepository
     * @param NormalizerInterface $normalizer
     * @param LibPhoneNumber $libPhoneNumber
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getById(
        int $id,
        OrganizationRepository $organizationRepository,
        NormalizerInterface $normalizer,
        LibPhoneNumber $libPhoneNumber
    )
    {
        $organization = $organizationRepository->find($id);

        if (!$organization instanceof Organization) {
            throw new NotFoundException("Organization not found", "organization_not_found");
        }

        $phoneUtil = $libPhoneNumber->getPhoneUtil();

        $organizationNormalized = $normalizer->normalize($organization, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "name",
                "cpp",
                "inn",
                "sphereActivity",
                "site",
                "emails" => [
                    "label",
                    "value"
                ],
                "phones" => [
                    "id",
                    "countryCallingCode",
                    "countryCode",
                    "label",
                    "value"
                ],
                "responsible" => [
                    "id",
                    "firstName",
                    "lastName"
                ],
                "tags" => [
                    "id",
                    "name"
                ],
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
        return $this->json($organizationNormalized);
    }

    /**
     * @Route(
     *     methods={"POST"}
     * )
     * @param Request $request
     * @param UserRepository $userRepository
     * @param OrganizationTagRepository $organizationTagRepository
     * @param EntityManagerInterface $manager
     * @param LibPhoneNumber $libPhoneNumber
     * @return Response
     * @throws BadRequestException
     */
    public function post(
        Request $request,
        UserRepository $userRepository,
        OrganizationTagRepository $organizationTagRepository,
        EntityManagerInterface $manager,
        LibPhoneNumber $libPhoneNumber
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
//        foreach ($request->get("emails", []) as $item) {
//            $email = new OrganizationEmail($item["value"], $item["label"], $organization);
//            $organization->addEmail($email);
//        }

        // Phones
        $phoneUtil = $libPhoneNumber->getPhoneUtil();
        foreach ($request->get("phones", []) as $item) {
            if (!$libPhoneNumber->validate($item["value"], $phoneUtil->getRegionCodeForCountryCode($item["country_calling_code"]))) {
                throw new BadRequestException("Invalid phone number", "invalid_phone_number");
            }

            $phoneNumber = $libPhoneNumber->parsePhoneNumber($item["value"]);

            $phone = new OrganizationPhone();
            $phone->setLabel($item["label"]);
            $phone->setValue($phoneUtil->format($phoneNumber, PhoneNumberFormat::E164));
            $phone->setCountrycallingCode($item["country_calling_code"]);
            $phone->setCountryCode($item["country_code"]);
            $phone->setOrganization($organization);
            $organization->addPhone($phone);
        }

        $manager->persist($organization);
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
     * @param OrganizationRepository $organizationRepository
     * @param OrganizationTagRepository $organizationTagRepository
     * @param OrganizationPhoneRepository $organizationPhoneRepository
     * @param OrganizationEmailRepository $organizationEmailRepository
     * @param EntityManagerInterface $manager
     * @param LibPhoneNumber $libPhoneNumber
     * @return Response
     * @throws BadRequestException
     * @throws NotFoundException
     */
    public function put(
        int $id,
        Request $request,
        UserRepository $userRepository,
        OrganizationRepository $organizationRepository,
        OrganizationTagRepository $organizationTagRepository,
        OrganizationPhoneRepository $organizationPhoneRepository,
        OrganizationEmailRepository $organizationEmailRepository,
        EntityManagerInterface $manager,
        LibPhoneNumber $libPhoneNumber
    )
    {
        $organization = $organizationRepository->find($id);

        if (!$organization instanceof Organization) {
            throw new NotFoundException("Organization not found.", "organization_not_found");
        }

        $organization->setName($request->get("name"));
        $organization->setInn($request->get("inn", null));
        $organization->setCpp($request->get("cpp", null));
        $organization->setSphereActivity($request->get("sphere_activity", null));
        $organization->setSite($request->get("site", null));
        $organization->setResponsible($userRepository->find($request->get("responsible", 0)));

        // Tags
        $organization->getTags()->clear();
        foreach ($request->get("tags", []) as $item) {
            if (is_numeric($item)) {
                $tag = $organizationTagRepository->find($item);
            } else {
                $tag = new OrganizationTag();
                $tag->setName($item);
                $tag->setOrganization($organization);
                $manager->persist($tag);
            }

            if ($tag instanceof OrganizationTag) {
                $organization->addTag($tag);
                $tag->setOrganization($organization);
                $manager->persist($organization);
            }
        }

        $emails = new ArrayCollection();
        foreach ($request->get("emails", []) as $item) {
            $email= new OrganizationEmail();
            $email->setOrganization($organization);
            $email->setLabel($item["label"]);
            $email->setValue($item["value"]);
            $manager->persist($email);
            $emails->add($email);
        }

        // Delete old emails
        $organization->getEmails()->map(function ($object) use ($organization, $manager) {
            $manager->remove($object);
        });
        $organization->setEmails($emails);

        // Phones
        $phones = new ArrayCollection();
        foreach ($request->get("phones", []) as $item) {
            if (!$libPhoneNumber->validate($item["value"], $item["country_code"])) {
                throw new BadRequestException("Invalid phone number", "invalid_phone_number");
            }
            $phoneNumber = $libPhoneNumber->parsePhoneNumber($item["value"], $item["country_code"]);
            $organizationPhone = new OrganizationPhone();
            $organizationPhone->setLabel($item["label"]);
            $organizationPhone->setValue($phoneNumber->getNationalNumber());
            $organizationPhone->setCountryCode($item["country_code"]);
            $organizationPhone->setCountrycallingCode($phoneNumber->getCountryCode());
            $organizationPhone->setOrganization($organization);
            $phones->add($organizationPhone);
            $manager->persist($organizationPhone);
        }
        $organization->getPhones()->map(function ($object) use ($organization, $manager) {
            $manager->remove($object);
        });
        $organization->setPhones($phones);

        $manager->persist($organization);
        $manager->flush();

        return new Response("", Response::HTTP_NO_CONTENT);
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
        /** @var User $user */
        $user = $this->getUser();
        $organization = $user->getOrganization();

        if ($organization instanceof Organization) {
            $tags = $organization->getTags();
        } else {
            $organizationTagRepository->findAll();
        }

        $tagsNormalized = $normalizer->normalize($tags, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "name"
            ]
        ]);

        return $this->json($tagsNormalized);
    }
}
