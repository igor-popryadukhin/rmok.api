<?php

namespace App\Controller;

use App\Repository\ContactRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class ContactController
 * @package App\Controller
 * @Route("/contacts")
 */
class ContactController extends AbstractController
{
    /**
     * @Route(
     *     methods={"GET"}
     * )
     * @param Request $request
     * @param ContactRepository $contactRepository
     * @param NormalizerInterface $normalizer
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getContacts(Request $request, ContactRepository $contactRepository, NormalizerInterface $normalizer)
    {
        $contacts = $contactRepository->findAll();

        $contactsNormalized = $normalizer->normalize($contacts, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "firstName",
                "lastName",
                "middleName",
                "city",
                "phoneNumberDefault" => [
                    "id", "value", "type"
                ],
                "user" => [
                    "id", "firstName", "lastName", "middleName"
                ]
            ],
            AbstractNormalizer::CALLBACKS => [
                "type" => function ($inner) {
                    return $inner->getId();
                }
            ]
        ]);

        return $this->json([
            "count" => 0,
            "items" => $contactsNormalized
        ]);
    }

    /**
     * @Route(
     *     path="/{id}",
     *     methods={"GET"}
     * )
     * @param int $id
     * @param ContactRepository $contactRepository
     * @param NormalizerInterface $normalizer
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getById(int $id, ContactRepository $contactRepository, NormalizerInterface $normalizer)
    {
        $contact = $contactRepository->find($id);

        $contactsNormalized = $normalizer->normalize($contact, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "firstName",
                "lastName",
                "middleName",
                "city",
                "region",
                "phoneNumbers" => [ "id", "value" ]
            ]
        ]);

        return $this->json($contactsNormalized);
    }
}
