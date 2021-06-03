<?php

namespace Src\Controller\App;


use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\PhoneNumberFormat;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception;
use Psr\Log\LoggerInterface;
use Src\Classes\AbstractController;
use Src\Classes\FIOAnalyzerHelper;
use Src\Entity\Contact;
use Src\Entity\ContactPhone;
use Src\Exception\Http\MimeTypeException;
use Src\Service\LibPhoneNumber;
use Src\Validator\PropertyValidator\Constraints\ContactScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Class ContactImportController
 *
 * @package Src\Controller\App
 * @Route("/contacts/import")
 */
class ContactImportController extends AbstractController
{

    /**
     *
     * @Route(
     *     methods={"POST"}
     * )
     *
     * @param Request                $request
     * @param EntityManagerInterface $manager
     * @param LibPhoneNumber         $libPhoneNumber
     * @param PropertyValidator      $propertyValidator
     * @param ValidatorInterface     $validator
     *
     * @param LoggerInterface        $logger
     *
     * @return JsonResponse
     * @throws MimeTypeException
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     */
    public function importContacts(
        Request $request,
        EntityManagerInterface $manager,
        LibPhoneNumber $libPhoneNumber,
        PropertyValidator $propertyValidator,
        ValidatorInterface $validator,
        LoggerInterface $logger
    ): JsonResponse
    {

        $uploadedFile = $request->files->get('files');

        // Проверяем файл на тип MIME
        $fileValidator = $validator->validate(
            $uploadedFile,
            new File([
                'maxSize' => ini_get('upload_max_filesize'),
                'mimeTypes' => [
                    'application/vnd.ms-excel',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'text/csv'
                ]
            ])
        );

        if ($fileValidator->count() > 0) {
            $violation = $fileValidator[0];
            throw new MimeTypeException($violation->getMessage());
        }

        try {
            $spreadsheet = IOFactory::load($uploadedFile);
            // Убираем первую строку с названиями столбцов
            $spreadsheet->getActiveSheet()->removeRow(1);
            // Данные превращаются в массив
            $sheetData = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

            // Счетчик вставленных строк в БД.
            // @TODO Может есть готовый метод в доктрине
            $countInsertRow = 0;
            // Размер пакета для вставки
            $batchSize = 40;
            $fioNormalInstance = new FIOAnalyzerHelper();
            foreach ($sheetData as $key => $row) {
                try {
                    // Удаляем все лишние пробелы
                    $rowFIO = preg_replace('/^ +| +$|( ) +/m', '$1', $row["A"]);
                    $fioNormal = $fioNormalInstance->fioNormalizer($rowFIO);
                    $phones = explode(",", $row["C"]);

                    $importData = [
                        "first_name" => $fioNormal["first_name"] ?? null,
                        "last_name" => $fioNormal["last_name"] ?? null,
                        "middle_name" => $fioNormal["middle_name"] ?? null,
                        "phones" => [],
                        "notes" => $row["D"] ?? null,
                        "city" => $row["F"] ?? null,
                        "address" => null,
                        "region" => $row["E"] ?? null
                    ];

                    foreach ($phones as $phone) {
                        $importData["phones"][] = [
                            "label" => "Частный",
                            "value" => $phone
                        ];
                    }

                    // Проверяем на сопоставление полей с БД
                    $propertyValidator->validate($importData, ContactScheme::class);

                    $contact = new Contact();
                    $contact->setFirstName($importData["first_name"]);
                    $contact->setLastName($importData["last_name"]);
                    $contact->setMiddleName($importData["middle_name"]);
                    $contact->setNotes($importData["notes"]);
                    $contact->setCity($importData["city"]);
                    $contact->setRegion($importData["region"]);
                    $contact->setAddress($importData["address"]);

                    $contact->setOwner($this->getUser());
                    $contact->setOrganization($this->getUser()->getOrganization());
                    $contact->setProject($this->getUser()->getProject());

                    foreach ($importData["phones"] as $item) {

                        $number = $libPhoneNumber->parsePhoneNumber($item["value"], "RU");

                        $contactPhone = new ContactPhone();
                        $contactPhone->setRaw($libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::E164));
                        $contactPhone->setCountryCode("RU");
                        $contactPhone->setCountryCallingCode($number->getCountryCode());
                        $contactPhone->setInternational($libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::INTERNATIONAL));
                        $contactPhone->setLabel(empty(!$item["label"]) ? $item["label"] : null);
                        $contactPhone->setContact($contact);

                        $manager->persist($contactPhone);
                    }
                    $manager->persist($contact);
                    if (($key % $batchSize) === 0) {
                        $manager->flush();
                    }
                    $countInsertRow++;
                } catch (\Exception $exception) {
                    $logger->critical($exception->getMessage());
                }
            }
            $manager->flush();
        } catch (Exception $e) {
            throw new MimeTypeException($e->getMessage());
        }

        return $this->json([
            "data" => [
                "status" => "ok",
                "count_insert_contacts" => $countInsertRow
            ]
        ], Response::HTTP_CREATED);
    }
}
