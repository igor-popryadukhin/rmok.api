<?php

namespace App\Service;

use App\DBAL\ContactDetailsType;
use App\Entity as Entity;
use App\Exception\Http\BadRequestException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use PhpOffice as PhpOffice;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactsImport extends AbstractService
{
    private array $columnMap = [
        "fio" => "A",
        "tags" => "C",
        "phones" => "B",
        "city" => "F",
        "region" => "G",
        "address" => "H",
        "notes" => "I",
    ];
    private array $tags = [];

    public function __construct(
        private KernelInterface   $kernel,
        private FIOAnalyzerHelper $fioAnalyzerHelper
    )
    {
    }

    /**
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @return void
     * @throws \App\Exception\Http\AccessDeniedException
     * @throws \App\Exception\Http\BadRequestException
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     * @throws \libphonenumber\NumberParseException
     * @throws \Exception
     */
    public function import(Request $request): void
    {
        $this->validateRequest($request);

        /** @var \Symfony\Component\HttpFoundation\File\UploadedFile $file */
        $file = $request->files->get("file");

        $this->getEntityManager()->getConnection()->getConfiguration()->setSQLLogger(null);
        $spreadsheet = PhpOffice\PhpSpreadsheet\IOFactory::load($file->getRealPath());

        // Данные превращаются в массив
        $rowIterator = $spreadsheet->getActiveSheet()->getRowIterator(2);

        $batchSize = 50;
        $i = 1;
        $total = $spreadsheet->getActiveSheet()->getHighestDataRow(); // Общее количество строк в активной книге.

        //<editor-fold desc="Перебор строк активной книги.">
        while ($rowIterator->valid()) {
            $row = $rowIterator->current();
            $cellIterator = $row->getCellIterator();

            $contact = new Entity\Contact($this->getUser());

            while ($cellIterator->valid()) {
                $cell = $cellIterator->current();

                switch ($cell->getColumn()) {
                    case $this->columnMap["fio"]:
                    {
                        if (!empty($cell->getValue())) {
                            $nameArray = $this->fioAnalyzerHelper->fioNormalizer($cell->getValue());
                            $contact->setFirstName($nameArray["first_name"]);
                            $contact->setLastName($nameArray["last_name"]);
                            $contact->setMiddleName($nameArray["middle_name"]);
                        }
                        break;
                    }
                    case $this->columnMap["phones"]:
                    {
                        $contactsValues = explode(",", $cell->getValue());
                        $contactsValues = array_map("trim", $contactsValues);

                        foreach ($contactsValues as $value) {
                            $pn = PhoneNumberUtil::getInstance()
                                ->parse($value, "RU");

                            $contactDetails = new Entity\ContactDetails(
                                contact: $contact,
                                type: ContactDetailsType::PHONE,
                                value: PhoneNumberUtil::getInstance()->format($pn, PhoneNumberFormat::E164)
                            );

                            $contactDetails->setLabel("Номер телефона");
                            $contact->getContactDetails()->add($contactDetails);

                            unset($pn);
                        }
                        break;
                    }
                    case $this->columnMap["region"]:
                    {
                        $contact->setRegion($cell->getValue());
                        break;
                    }
                    case $this->columnMap["city"]:
                    {
                        $contact->setCity($cell->getValue());
                        break;
                    }
                    case $this->columnMap["address"]:
                    {
                        $contact->setAddress($cell->getValue());
                        break;
                    }
                    case $this->columnMap["notes"]:
                    {
                        $contact->setNotes($cell->getValue());
                        break;
                    }
                    case $this->columnMap["tags"]:
                    {
                        if (is_string($cell->getValue()) and !empty($cell->getValue())) {
                            $tagNames = explode(",", $cell->getValue());
                            $tagNames = array_map(function ($e) {
                                return trim($e);
                            }, $tagNames);

                            foreach ($tagNames as $tagName) {
                                $contactTag = $this->getTag($tagName);
                                $contactTag->setOrganization($contact->getOrganization());
                                $contact->getTags()->add($contactTag);
                            }

                            unset($tagNames);
                        }
                        break;
                    }
                }

                $cellIterator->next();
            }

            unset($cellIterator);

            $this->getEntityManager()->persist($contact);

            if (($i % $batchSize) === 0) {
                $this->getEntityManager()->flush();
            }

            $i++;

            $rowIterator->next();
        }
        //</editor-fold>

        // Сохранять объекты, которые не составляли целую партию
        $this->getEntityManager()->flush();
    }

    /**
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @return void
     * @throws \App\Exception\Http\BadRequestException
     */
    private function validateRequest(Request $request): void
    {
        $violations = $this->validator
            ->validate([
                "file" => $request->files->get("file")
            ],
                new Assert\Collection([
                    "fields" => [
                        "file" => [
                            new Assert\File([
                                "maxSize" => ini_get("upload_max_filesize"),
                                "mimeTypes" => [
                                    "application/vnd.ms-excel",
                                    "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
                                    "text/plain",
                                    "text/csv"
                                ]
                            ])
                        ],
                    ]
                ])
            );


        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = [
                    "property_name" => $violation->getPropertyPath(),
                    "value" => $violation->getInvalidValue(),
                    "message" => $violation->getMessage(),
                    "code" => $violation->getCode()
                ];
            }

            throw new BadRequestException("Bad Request", "bad_request", $errors);
        }
    }

    /**
     * @param string $name
     *
     * @return \App\Entity\ContactTag
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    private function getTag(string $name): Entity\ContactTag
    {
        if (key_exists($name, $this->tags)) {
            return $this->tags[$name];
        }

        $contactTag = $this->getEntityManager()
            ->getRepository(Entity\ContactTag::class)
            ->findOneBy(["name" => $name]);

        if (!$contactTag instanceof Entity\ContactTag) {
            $contactTag = new Entity\ContactTag();
            $contactTag->setName($name);
            $contactTag->setColor("#" . str_pad(dechex(mt_rand(0, 0xFFFFFF)), 6, "0", STR_PAD_LEFT));
        }

        return $this->tags[$name] = $contactTag;
    }
}