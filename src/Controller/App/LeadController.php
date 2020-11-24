<?php

namespace Src\Controller\App;

use DateTime;
use Exception;
use libphonenumber\PhoneNumberFormat;
use Src\Entity\ContactPhone;
use Src\Entity\User;
use Src\Entity\UserRole;
use Src\Repository\ContactRepository;
use Src\Service\LibPhoneNumber;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class LeadController
 * @package Src\Controller\App
 * @Route("/leads")
 */
class LeadController extends AbstractController
{
	/**
	 * @Route(
	 *     methods={"GET"}
	 * )
	 * @param Request $request
	 * @param ContactRepository $contactRepository
	 * @param NormalizerInterface $normalizer
	 * @param User $currentUser
	 * @param UserRole $role
	 * @param LibPhoneNumber $libPhoneNumber
	 * @return JsonResponse
	 * @throws ExceptionInterface
	 */
    public function getLeads(
        Request $request,
        ContactRepository $contactRepository,
        NormalizerInterface $normalizer,
        User $currentUser,
        UserRole $role,
        LibPhoneNumber $libPhoneNumber
    )
    {
        $dateRange = [];
        if ($request->query->has("dates")) {
			$dateRange = array_map(function ($item) {
        		$date = new DateTime();
				$date->setTimestamp($item);
        		return $date;
			}, explode(",", $request->get("dates")));
		}

        $orderBy = [];
		$orderBy[] = ["sort" => "created_at", "order" => "DESC"];

		$contacts = $contactRepository->findContacts(
			$currentUser->getId(),
			$currentUser->getOrganization()->getId(),
			$currentUser->getProject()->getId(),
			$request->get("q", ""),
			$dateRange,
			$orderBy,
			true,
			$request->get("offset", 0),
			$request->get("count", 100)
		);

        $contactsCount = $contactRepository->getLastQueryCount();

		$phoneNumberUtil = $libPhoneNumber->getPhoneUtil();
        $contactsNormalized = $normalizer->normalize($contacts, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "firstName",
                "lastName",
                "middleName",
                "city",
				"defaultPhone" => ["id", "value", "label", "countryCode", "countryCallingCode"],
				"phones" => ["id", "value", "label", "countryCode", "countryCallingCode"],
                "user" => [
                    "id", "firstName", "lastName", "middleName"
                ],
				"createdAt",
            ],
            AbstractNormalizer::CALLBACKS => [
				"createdAt" => function ($inner) {
					if ($inner instanceof DateTime) {
						return $inner->getTimestamp();
					}
					return $inner;
				},
				"value" => function ($inner, $outer) use ($phoneNumberUtil, $role, $libPhoneNumber) {

					if ($outer instanceof ContactPhone) {
						$phoneNumber = $libPhoneNumber->parsePhoneNumber($inner);

						try {
							$phoneNumberInternational = $phoneNumberUtil->format($phoneNumber, PhoneNumberFormat::INTERNATIONAL);
						}catch (Exception $exception) {
							$phoneNumberInternational = "";
						}

						try {
							$e164 = $phoneNumberUtil->format($phoneNumber, PhoneNumberFormat::E164);
						}catch (Exception $exception) {
							$e164 = "";
						}

						// Hide the number from the administrator
						if ($role->isAdmin()) {
							return [
								"international" => preg_replace('/([a-z0-9- ]{6})([0-9a-z- ]+)([a-z0-9- ]{6})$/ism', "$1***$3", $phoneNumberInternational),
								"e164" => preg_replace('/([a-z0-9- ]{4})([0-9a-z-]+)([a-z0-9-\s]{3})$/ism', "$1***$3", $e164)
							];
						} else {
							return  [
								"international" => $phoneNumberInternational,
								"e164" => $e164
							];
						}
					}

					return $inner;
				}
			]
        ]);

        return $this->json([
            "count" => $contactsCount,
            "items" => $contactsNormalized
        ]);
    }
}
