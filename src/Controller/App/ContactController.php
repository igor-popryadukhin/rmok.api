<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\NonUniqueResultException;
use Exception;
use libphonenumber\PhoneNumberFormat;
use Src\Classes\AbstractController;
use Src\DBAL\ContactHistoryType;
use Src\Entity\Contact;
use Src\Entity\ContactEmail;
use Src\Entity\ContactHistory;
use Src\Entity\ContactPhone;
use Src\Entity\Status;
use Src\Entity\User;
use Src\Entity\UserRole;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ConflictException;
use Src\Exception\Http\ForbiddenException;
use Src\Exception\Http\NotFoundException;
use Src\Repository\ContactHistoryRepository;
use Src\Repository\ContactPhoneRepository;
use Src\Repository\ContactRepository;
use Src\Repository\StatusRepository;
use Src\Security\Voter\ContactVoter;
use Src\Service\LibPhoneNumber;
use Src\Validator\PropertyValidator\Constraints\ContactScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class ContactController
 * @package Src\Controller\App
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
     * @param UserRole $role
     * @param LibPhoneNumber $libPhoneNumber
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getContacts(
        Request $request,
        ContactRepository $contactRepository,
        NormalizerInterface $normalizer,
        UserRole $role,
        LibPhoneNumber $libPhoneNumber
    )
    {
        /** @var User $user */
        $user = $this->getUser();

        $dateRange = [];
//        if ($request->query->has("dates")) {
//			$dateRange = array_map(function ($item) {
//        		$date = new DateTime();
//				$date->setTimestamp($item);
//        		return $date;
//			}, explode(",", $request->get("dates")));
//		}

        if ($role->isAdmin()) {
            $contacts = $contactRepository->findContacts(
              $request->get("user_id", 0),
              $request->get("organization_id", 0),
              $request->get("project_id", 0),
              $request->get("q", ""),
			  $dateRange,
				[],
              $request->get("offset", 0),
              $request->get("count", 100)
            );
        }elseif ($role->isLeaderCC()) {
            $contacts = $contactRepository->findContacts(
              $request->get("user_id", 0),
              $user->getOrganization()->getId(),
			  $request->get("project_id", 0),
			  $request->get("q", ""),
			  $dateRange,
				[],
              $request->get("offset", 0),
              $request->get("count", 100)
            );
        }else{
            $contacts = $contactRepository->findContacts(
              $user->getId(),
              $user->getOrganization()->getId(),
              $user->getProject()->getId(),
			  $request->get("q", ""),
			  $dateRange,
				[],
              $request->get("offset", 0),
              $request->get("count", 100)
            );
        }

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

	/**
	 * @Route(
	 *     methods={"POST"}
	 * )
	 * @param Request $request
	 * @param EntityManagerInterface $manager
	 * @param LibPhoneNumber $libPhoneNumber
	 * @param User $currentUser
	 * @param UserRole $currentUserRole
	 * @param PropertyValidator $propertyValidator
	 * @return Response
	 * @throws BadRequestException
	 */
    public function postContacts(
        Request $request,
        EntityManagerInterface $manager,
        LibPhoneNumber $libPhoneNumber,
		User $currentUser,
		UserRole $currentUserRole,
		PropertyValidator $propertyValidator
    ): Response
	{
    	// Проверяю входящие данные
		$propertyValidator->validate($request->request->all(), ContactScheme::class, null, true, "post");

		$currentUser = $this->getUser();
		$currentUserRole = $currentUser->getRole();

        $contact = new Contact();
        $contact->setFirstName($request->get("first_name"));
        $contact->setLastName($request->get("last_name"));
        $contact->setMiddleName($request->get("middle_name", null));
        $contact->setNotes($request->get("notes", null));

        if ($currentUserRole->isOperator()) {
			$contact->setUser($currentUser);
			$contact->setOrganization($currentUser->getOrganization());
			$contact->setProject($currentUser->getProject());
		}

        // Emails
        $emails = $request->get("emails", []);
        foreach ($emails as $item) {

            $contactEmail = new ContactEmail();
            $contactEmail->setValue($item["value"]);
            $contactEmail->setLabel($item["label"]);
            $contactEmail->setContact($contact);

            $manager->persist($contactEmail);
        }

        // Phones
        $phones = $request->get("phones", []);
        foreach ($phones as $item) {

            $number = $libPhoneNumber->parsePhoneNumber($item["value"], $item["country_code"]);

            $contactPhone = new ContactPhone();
            $contactPhone->setValue($libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::E164));
            $contactPhone->setCountryCode($item["country_code"]);
            $contactPhone->setCountryCallingCode($number->getCountryCode());
            $contactPhone->setInternational($libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::INTERNATIONAL));
            $contactPhone->setLabel(empty(!$item["label"]) ? $item["label"] : null);
            $contactPhone->setContact($contact);

            $manager->persist($contactPhone);
        }
		$manager->persist($contact);
        $manager->flush();
        return new Response("", Response::HTTP_CREATED);
    }


    /**
     * @Route(
     *     path="/{contact_id}/phone/{phone_number_id}/default",
     *     requirements={"contact_id": "\d+", "phone_number_id": "\d+"},
     *     methods={"PATCH"}
     * )
     * @param int $contact_id
     * @param int $phone_number_id
     * @param Request $request
     * @param ContactRepository $contactRepository
     * @param ContactPhoneRepository $contactPhoneRepository
     * @param EntityManagerInterface $manager
     * @param TranslatorInterface $translator
     * @return Response
     * @throws NotFoundException
     */
    public function setDefaultPhoneNumber(
      int $contact_id,
      int $phone_number_id,
      Request $request,
      ContactRepository $contactRepository,
      ContactPhoneRepository $contactPhoneRepository,
      EntityManagerInterface $manager,
      TranslatorInterface $translator
    )
    {
        $contact = $contactRepository->find($contact_id);

        if (!$contact instanceof Contact) {
            throw new NotFoundException($translator->trans("Contact not found.", [], null, $request->getLocale()), "contact_not_found");
        }

        $contactPhone = $contactPhoneRepository->find($phone_number_id);

        if (!$contactPhone instanceof ContactPhone) {
            throw new NotFoundException($translator->trans("The phone number was not found.", [], null, $request->getLocale()), "phone_number_not_found");
        }

        $contact->setDefaultPhone($contactPhone);

        $manager->flush();

        return new Response("", Response::HTTP_NO_CONTENT);
    }


    /**
     * @Route(
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int $id
     * @param ContactRepository $contactRepository
     * @param NormalizerInterface $normalizer
     * @param LibPhoneNumber $libPhoneNumber
     * @param UserRole $role
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getById(
        int $id,
        ContactRepository $contactRepository,
        NormalizerInterface $normalizer,
        LibPhoneNumber $libPhoneNumber,
        UserRole $role
    )
    {
        $contact = $contactRepository->find($id);

        if (!$contact instanceof Contact) {
            throw new NotFoundException("Contact not found", "contact_not_found");
        }

        $phoneNumberUtil = $libPhoneNumber->getPhoneUtil();
        $contactsNormalized = $normalizer->normalize($contact, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "firstName",
                "lastName",
                "middleName",
                "city",
                "region",
                "notes",
                "defaultPhone" => ["id", "value", "label", "countryCode", "countryCallingCode"],
                "phones" => ["id", "value", "label", "countryCode", "countryCallingCode"],
                "emails" => ["id", "value", "label"],
                "owner" => ["id", "firstName", "lastName", "middleName"]
            ],

            AbstractNormalizer::CALLBACKS => [

                // todo: For performance it is better to keep pre-formatted variants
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

        return $this->json($contactsNormalized);
    }

    /**
     * @Route(
     *     path="/{number}",
     *     requirements={"number": "^(8|\+\d{1,3})(\d{10}|\s([0-9]{1,3})\s(\d{3}-\d{2}-\d{2})|(|\s+)\((\d+)\)(|\s)([0-9]{7}|\s(\d{3})\s(\d{4})))"},
     *     methods={"GET"}
     * )
     * @param string $number
     * @param ContactRepository $contactRepository
     * @param NormalizerInterface $normalizer
     * @param LibPhoneNumber $libPhoneNumber
     * @return JsonResponse
     * @throws BadRequestException
     * @throws ExceptionInterface
     * @throws NotFoundException
     * @throws NonUniqueResultException
     */
    public function getByPhoneNumber(
        string $number,
        ContactRepository $contactRepository,
        NormalizerInterface $normalizer,
        LibPhoneNumber $libPhoneNumber
    )
    {
        if (!$libPhoneNumber->validate($number)) {
            throw new BadRequestException('The phone number is incorrect', 'invalid_phone_number');
        }
        $phoneNumber = $libPhoneNumber->parsePhoneNumber($number);
        $phoneUtils = $libPhoneNumber->getPhoneUtil();

        $contact = $contactRepository->findByPhoneNumber(
        	$phoneUtils->format($phoneNumber, PhoneNumberFormat::E164)
		);

        if (!$contact instanceof Contact) {
            throw new NotFoundException("Contact not found", "contact_not_found");
        }

        $contactsNormalized = $normalizer->normalize($contact, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "firstName",
                "lastName",
                "middleName",
                "city",
                "region",
                "notes",
                "defaultPhone" => ["id", "value", "label", "countryCode", "countryCallingCode"],
                "phones" => ["id", "value", "type"],
                "emails" => ["id", "value", "type"],
                "user" => ["id", "firstName", "lastName", "middleName"]
            ],

            AbstractNormalizer::CALLBACKS => [
                "value" => function ($inner, $outer) use ($libPhoneNumber) {

                    if ($outer instanceof ContactPhone) {
                        $phoneNumber = $libPhoneNumber->parsePhoneNumber($inner);
                        return $libPhoneNumber->getPhoneUtil()->format($phoneNumber, PhoneNumberFormat::E164);
                    }

                    return $inner;
                }
            ]
        ]);

        return $this->json($contactsNormalized);
    }

    /**
     * @Route(
     *     path="/{id}",
     *     requirements={"id": "\d+"},
     *     methods={"DELETE"}
     * )
     * @param int $id
     * @param ContactRepository $contactRepository
     * @param EntityManagerInterface $manager
     * @return Response
     * @throws NotFoundException
     * @throws ConflictException
     */
    public function delete(
        int $id,
        ContactRepository $contactRepository,
        EntityManagerInterface $manager
    )
    {
        $this->denyAccessUnlessGranted(ContactVoter::DELETE, Contact::class);

        $contact = $contactRepository->find($id);

        if (!$contact instanceof Contact) {
            throw new NotFoundException("Contact not found", "contact_not_found");
        }

        try {
            $manager->remove($contact);
            $manager->flush();
        } catch (Exception $exception) {
            throw new ConflictException("Contact could not be deleted", "conflict");
        }

        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * @Route(
     *     path="/{contact_id}/history",
     *     requirements={"contact_id": "\d+"},
     *     methods={"GET"}
     * )
     * @param int $contact_id
     * @param Request $request
     * @param ContactHistoryRepository $contactHistoryRepository
     * @param NormalizerInterface $normalizer
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getHistory(
        int $contact_id,
        Request $request,
        ContactHistoryRepository $contactHistoryRepository,
        NormalizerInterface $normalizer
    )
    {

        $contactHistory = $contactHistoryRepository
            ->findByContactId(
            	$contact_id,
				ContactHistoryType::convert($request->get("filter", "")),
				$request->get("offset", 0),
				$request->get("count", 100)
			);
        $contactHistoryCount = $contactHistoryRepository->getLastQueryCount();

        $contactHistoryNormalized = $normalizer->normalize($contactHistory, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "startTime",
                "sessionStartTime",
                "sessionEndTime",
                "endTime",
                "direction",
                "status",
                "statusColor",
                "comment",
                "type",
                "target",
                "createdAt"
            ],

            AbstractNormalizer::CALLBACKS => [
				"sessionStartTime" => function ($inner) {
					if ($inner instanceof DateTime) {
						return $inner->getTimestamp();
					}
					return $inner;
				},

				"sessionEndTime" => function ($inner) {
					if ($inner instanceof DateTime) {
						return $inner->getTimestamp();
					}
					return $inner;
				},

                "startTime" => function ($inner) {
                    if ($inner instanceof DateTime) {
                        return $inner->getTimestamp();
                    }
                    return $inner;
                },

                "endTime" => function ($inner) {
                    if ($inner instanceof DateTime) {
                        return $inner->getTimestamp();
                    }
                    return $inner;
                },

				"createdAt" => function ($inner) {
					if ($inner instanceof DateTime) {
						return $inner->getTimestamp();
					}
					return $inner;
				},
            ]
        ]);

        // Transformation
        $contactHistoryNormalized = array_map(function ($inner) {

        	// Call time
			try {
				$start = new DateTime();
				$end = new DateTime();

				$start->setTimestamp($inner['start_time']);
				$end->setTimestamp($inner['end_time']);

				$inner['duration'] = $end->diff($start, true)->s;
			} catch (Exception $exception) {
				$inner['duration'] = 0;
			}

			// Session time
			try {
				$sessionStart = new DateTime();
				$sessionEnd = new DateTime();
				$sessionStart->setTimestamp($inner['session_start_time']);
				$sessionEnd->setTimestamp($inner['session_end_time']);
				$inner['session_duration'] = $sessionEnd->diff($sessionStart, true)->s;
			} catch (Exception $exception) {
				$inner['session_duration'] = 0;
			}


			return $inner;
        }, $contactHistoryNormalized);

        return $this->json([
            "count" => $contactHistoryCount,
            "items" => $contactHistoryNormalized
        ]);
    }

	/**
	 * @Route(
	 *     path="/history/{history_id}",
	 *     requirements={"history_id": "\d+"},
	 *     methods={"GET"}
	 * )
	 * @param int $history_id
	 * @param Request $request
	 * @param ContactHistoryRepository $contactHistoryRepository
	 * @param NormalizerInterface $normalizer
	 * @param TranslatorInterface $translator
	 * @return JsonResponse
	 * @throws ExceptionInterface
	 * @throws NotFoundException
	 */
	public function getHistoryById(
		int $history_id,
		Request $request,
		ContactHistoryRepository $contactHistoryRepository,
		NormalizerInterface $normalizer,
		TranslatorInterface $translator
	)
	{
		$contactHistory = $contactHistoryRepository->find($history_id);

		if (!$contactHistory instanceof ContactHistory) {
			throw new NotFoundException($translator->trans("Contact history not found.", [], null, $request->getLocale()));
		}

		$contactHistoryNormalized = $normalizer->normalize($contactHistory, "json", [
			AbstractNormalizer::ATTRIBUTES => [
				"id",
				"startTime",
				"sessionStartTime",
				"sessionEndTime",
				"endTime",
				"direction",
				"status",
				"comment",
				"type",
				"target",
				"createdAt"
			],

			AbstractNormalizer::CALLBACKS => [
				"sessionStartTime" => function ($inner) {
					if ($inner instanceof DateTime) {
						return $inner->getTimestamp();
					}
					return $inner;
				},

				"sessionEndTime" => function ($inner) {
					if ($inner instanceof DateTime) {
						return $inner->getTimestamp();
					}
					return $inner;
				},

				"startTime" => function ($inner) {
					if ($inner instanceof DateTime) {
						return $inner->getTimestamp();
					}
					return $inner;
				},

				"endTime" => function ($inner) {
					if ($inner instanceof DateTime) {
						return $inner->getTimestamp();
					}
					return $inner;
				},

				"createdAt" => function ($inner) {
					if ($inner instanceof DateTime) {
						return $inner->getTimestamp();
					}
					return $inner;
				},
			]
		]);

		// Transformation
		// Call time
		try {
			$start = new DateTime();
			$end = new DateTime();

			$start->setTimestamp($contactHistoryNormalized['start_time']);
			$end->setTimestamp($contactHistoryNormalized['end_time']);

			$contactHistoryNormalized['duration'] = $end->diff($start, true)->s;
		} catch (Exception $exception) {
			$contactHistoryNormalized['duration'] = 0;
		}

		// Session time
		try {
			$sessionStart = new DateTime();
			$sessionEnd = new DateTime();
			$sessionStart->setTimestamp($contactHistoryNormalized['session_start_time']);
			$sessionEnd->setTimestamp($contactHistoryNormalized['session_end_time']);
			$contactHistoryNormalized['session_duration'] = $sessionEnd->diff($sessionStart, true)->s;
		} catch (Exception $exception) {
			$contactHistoryNormalized['session_duration'] = 0;
		}


		return $this->json($contactHistoryNormalized);
	}

	/**
	 * @Route(
	 *     path="/{contact_id}/history",
	 *     requirements={"contact_id": "\d+"},
	 *     methods={"POST"}
	 * )
	 * @param int $contact_id
	 * @param Request $request
	 * @param ContactRepository $contactRepository
	 * @param EntityManagerInterface $manager
	 * @param TranslatorInterface $translator
	 * @return Response
	 * @throws BadRequestException
	 * @throws NotFoundException
	 */
    public function postHistory(
        int $contact_id,
        Request $request,
        ContactRepository $contactRepository,
        EntityManagerInterface $manager,
		TranslatorInterface $translator
    )
    {
        $user = $this->getUser();
        $contact = $contactRepository->find($contact_id);

        if (!$contact instanceof Contact) {
            throw new NotFoundException("Contact not found", "contact_not_found");
        }

        // Date object indicating the time when the session started.
        // Takes its value at the moment when accepted event was fired.
        $startTime = new DateTime();
        $startTime->setTimestamp($request->get("start_timestamp", $startTime->getTimestamp()));

        // Date object indicating the time when the session ended.
        // Takes its value at the moment when ended event was fired.
        $endTime = new DateTime();
        $endTime->setTimestamp($request->get("end_timestamp", $endTime->getTimestamp()));

        $contactHistory = new ContactHistory();

        // Session time
		if ($request->get("type") == ContactHistoryType::CALL) {
			if (!$request->request->has("session_start_time") or !$request->request->has("session_end_time")) {
				throw new BadRequestException($translator->trans("Falsch formulierte Anfrage", [], null, $request->getLocale()));
			}
			$sessionStartTime = new DateTime();
			$sessionStartTime->setTimestamp($request->get("session_start_time"));

			$sessionEndTime = new DateTime();
			$sessionEndTime->setTimestamp($request->get("session_end_time"));

			$contactHistory->setSessionStartTime($sessionStartTime);
			$contactHistory->setSessionEndTime($sessionEndTime);
		}


        $contactHistory->setContact($contact);
        $contactHistory->setStartTime($startTime);
        $contactHistory->setEndTime($endTime);
        $contactHistory->setType($request->get("type"));
        $contactHistory->setDirection($request->get("direction", null));
        $contactHistory->setTarget($request->get("target", null));
        $contactHistory->setComment($request->get("comment", null));
        $contactHistory->setOwner($user);

        $manager->persist($contactHistory);
        $manager->flush();

        return $this->json([
        	"id" => $contactHistory->getId()
		], Response::HTTP_CREATED);
    }

	/**
	 * @Route(
	 *     path="/history/{history_id}",
	 *     requirements={"history_id": "\d+"},
	 *     methods={"PATCH"}
	 * )
	 * @param int $history_id
	 * @param Request $request
	 * @param ContactHistoryRepository $contactHistoryRepository
	 * @param StatusRepository $statusRepository
	 * @param EntityManagerInterface $manager
	 * @param TranslatorInterface $translator
	 * @param User $currentUser
	 * @param UserRole $userRole
	 * @return Response
	 * @throws ForbiddenException
	 * @throws NotFoundException
	 */
	public function patchHistory(
		int $history_id,
		Request $request,
		ContactHistoryRepository $contactHistoryRepository,
		StatusRepository $statusRepository,
		EntityManagerInterface $manager,
		TranslatorInterface $translator,
		User $currentUser,
		UserRole $userRole
	)
	{
		$contactHistory = $contactHistoryRepository->find($history_id);

		if (!$contactHistory instanceof ContactHistory) {
			throw new NotFoundException($translator->trans("Contact history not found.", [], null, $request->getLocale()));
		}

		// If an operator tries to update the information of another operator, throw an exception!
		if ($userRole->isOperator()) {
			if ($contactHistory->getOwner()->getId() !== $currentUser->getId()) {
				throw new ForbiddenException($translator->trans("Access denied!", [], null, $request->getLocale()));
			}
		}

		if ($request->request->has("status_id")) {
			$status = $statusRepository->find($request->get("status_id", 0));
			if ($status instanceof Status) {
				$contactHistory->setStatus($status->getName());
				$contactHistory->setStatusColor($status->getGroup()->getColor());
			}
		}

		$contactHistory->setComment($request->get("comment", $contactHistory->getComment()));

		$manager->flush();

		return $this->json("", Response::HTTP_NO_CONTENT);
	}
}
