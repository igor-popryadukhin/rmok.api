<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\geocoding\PhoneNumberOfflineGeocoder;
use libphonenumber\PhoneNumberFormat;
use PhpOffice\PhpSpreadsheet\Exception;
use Src\Classes\AbstractController;
use Src\DBAL\LogActionType;
use Src\Entity\CommunicationQuality;
use Src\Entity\Contact;
use Src\Entity\ContactPhone;
use Src\Entity\User;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\NotFoundException;
use Src\Repository\CallQualityRepository;
use Src\Repository\ContactHistoryRepository;
use Src\Repository\ContactRepository;
use Src\Security\Voter\ContactVoter;
use Src\Service\ExportService;
use Src\Service\LibPhoneNumber;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Validator\Constraints as Assert;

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

    /**
     * Рейтинг качества звонка (1-5)
     *
     * @Route(
     *     path="/quality",
     *     methods={"POST"}
     * )
     * @param Request                $request
     * @param EntityManagerInterface $entityManager
     * @param PropertyValidator      $propertyValidator
     * @param ContactRepository      $contactRepository
     * @param LibPhoneNumber         $libPhoneNumber
     *
     * @return JsonResponse
     * @throws BadRequestException
     * @throws NotFoundException
     */
    public function setQuality(
        Request $request,
        EntityManagerInterface $entityManager,
        PropertyValidator      $propertyValidator,
        ContactRepository $contactRepository,
        LibPhoneNumber $libPhoneNumber
    ): JsonResponse
    {
        $propertyValidator->validate($request->request->all(), [
            "rating" => [
                new Assert\NotBlank(),
                new Assert\Positive(),
                new Assert\Range(["min" => 1, "max" => 5])
            ],
            "description" => [
                new Assert\Optional([
                    "constraints" => [
                        new Assert\Length(["max" => 255])
                    ]
                ])
            ],
            "contact_id" => [
               new Assert\NotBlank(),
               new Assert\Positive()
            ]
        ]);

        $quality = new CommunicationQuality();
        $quality->setRating($request->get("rating"));
        $quality->setDescription($request->get("description"));

        $contact = $contactRepository->find($request->get("contact_id"));

        if (!$contact instanceof Contact) {
            throw new NotFoundException("Contact not found", "contact_not_found");
        }

        $quality->setContact($contact);

        // Номер телефона raw
        $phone = $contact->getPhones()->map(function ($element) { return $element->getRaw(); })[0];

        // Страна словами
        $number = $libPhoneNumber->parsePhoneNumber($phone, "RU");
        $geocoder = PhoneNumberOfflineGeocoder::getInstance();
        $country = $geocoder->getDescriptionForNumber($number, "RU");
        $quality->setCountry($country);

        $quality->setUser($this->getUser());

        $entityManager->persist($quality);
        $entityManager->flush();

        return $this->json([
            "id" => $quality->getId()
        ], Response::HTTP_CREATED);
    }

    /**
     * @Route(
     *     path="/quality/export",
     *     methods={"POST"}
     * )
     * @param Request               $request
     * @param CallQualityRepository $callQualityRepository
     * @param ExportService         $exportService
     *
     * @return BinaryFileResponse
     * @throws Exception
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     *
     */
    public function getQualityExport(
        Request $request,
        CallQualityRepository $callQualityRepository,
        ExportService $exportService
    ): BinaryFileResponse
    {
        // @TODO: Сделать параметры фильтрации
        $callQualityData = new ArrayCollection($callQualityRepository->findAll());

        // Тип отчета для экспорта в эксель
        $reportType = "export_call_quality";

        // Проверяем тип файла
        if ($request->request->has("format")) {
            switch ($request->get("format", "excel")) {
                case "excel":
                {
                    $filesTemp = $exportService->setData($callQualityData, $reportType)->generateXlsx();
                    $fileExt = ".xlsx";
                    break;
                }
                case "csv":
                {
                    $filesTemp = $exportService->setData($callQualityData, $reportType)->generateCsv();
                    $fileExt = ".csv";
                    break;
                }
                default:
                {
                    $filesTemp = $exportService->setData($callQualityData, $reportType)->generateXlsx();
                    $fileExt = ".xlsx";
                }
            }
        } else {
            $filesTemp = $exportService->setData($callQualityData, $reportType)->generateXlsx();
            $fileExt = ".xlsx";
        }

        $this->logInfo(LogActionType::CONTACTEXPORT_EXPORTCONTACTS);

        // Имя файла с датой
        $fileName = "call_quality_" . (new DateTime("NOW"))->format('dmY_Hi') . $fileExt;

        return $this->file($filesTemp, $fileName);
    }
}
