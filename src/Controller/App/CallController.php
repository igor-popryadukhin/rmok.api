<?php

namespace Src\Controller\App;

use libphonenumber\PhoneNumberFormat;
use Src\Classes\AbstractController;
use Src\DBAL\LogActionType;
use Src\Entity\Contact;
use Src\Entity\ContactPhone;
use Src\Entity\User;
use Src\Repository\ContactHistoryRepository;
use Src\Security\Voter\ContactVoter;
use Src\Service\LibPhoneNumber;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class CallController
 *
 * @package Src\Controller\App
 * @Route("/calls")
 */
class CallController extends AbstractController
{
    /**
     * @Route(
     *     methods={"GET"}
     * )
     * @param Request                  $request
     * @param ContactHistoryRepository $contactHistoryRepository
     * @param NormalizerInterface      $normalizer
     * @param LibPhoneNumber           $libPhoneNumber
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getCalls(
        Request $request,
        ContactHistoryRepository $contactHistoryRepository,
        NormalizerInterface $normalizer,
        LibPhoneNumber $libPhoneNumber
    )
    {
        /** @var User $user */
        $user = $this->getUser();

        $contacts = $contactHistoryRepository->findByContactId(
            $user->getId(),
            $request->get("offset", 0),
            $request->get("count", 100)
        );
        $contactsCount = $contactHistoryRepository->getLastQueryCount();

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
                "owner" => [
                    "id", "firstName", "lastName", "middleName"
                ]
            ],
            AbstractNormalizer::CALLBACKS => [
                "type" => function ($inner) {
                    return $inner->getId();
                },

                "phoneNumberDefault" => function ($inner) use ($libPhoneNumber) {
                    if ($inner instanceof ContactPhone) {
                        $phoneNumber = $libPhoneNumber->parsePhoneNumber($inner->getRaw());
                        $phone_number = $libPhoneNumber->getPhoneUtil()->format($phoneNumber, PhoneNumberFormat::INTERNATIONAL);

                        if (!$this->isGranted(ContactVoter::VIEW, Contact::class)) {
                            $inner->setRaw(preg_replace('/([a-z0-9- ]{4})([0-9a-z-]+)([a-z0-9-\s]{3})$/ism', "$1***$3", $phone_number));
                        } else {
                            $inner->setRaw($phone_number);
                        }
                    }

                    return $inner;
                }
            ]
        ]);

        $this->logInfo(LogActionType::CALL_GETCALLS, [
            "count" => $contactsCount
        ]);

        return $this->json([
            "count" => $contactsCount,
            "items" => $contactsNormalized
        ]);
    }
}
