<?php


namespace App\Component\CommandBus\Command\Contact;


use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\DBAL\ContactDetailsType;
use App\Entity as Entity;
use App\Exception\Http\BadRequestException;
use App\Service\FIOAnalyzerHelper;
use Doctrine\ORM\EntityManagerInterface;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use PhpOffice as PhpOffice;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Validator\Constraints as Assert;


/**
 *
 */
class ContactImport extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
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
    private $tags = [];

    /**
     * @param \Symfony\Component\HttpKernel\KernelInterface $kernel
     * @param \Symfony\Component\Filesystem\Filesystem      $filesystem
     * @param \Doctrine\ORM\EntityManagerInterface          $entityManager
     * @param \App\Service\FIOAnalyzerHelper                $FIOAnalyzerHelper
     */
    public function __construct(
        private KernelInterface        $kernel,
        private Filesystem             $filesystem,
        private EntityManagerInterface $entityManager,
        private FIOAnalyzerHelper      $FIOAnalyzerHelper
    )
    {
    }

    /**
     *
     * @param InputInterface $input
     *
     * @return void
     * @throws BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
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
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param InputInterface  $input
     * @param OutputInterface $output
     *
     * @throws \Exception
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var \Symfony\Component\HttpFoundation\File\UploadedFile $file */
        $file = $input->getParameter("file");
        $fileName = uniqid("import_", true) . "." . $file->guessExtension();

        $destinationPath = sprintf("%s/var/%s/contacts/import", $this->kernel->getProjectDir(), $this->kernel->getEnvironment());
        if (!$this->filesystem->exists($destinationPath)) {
            $this->filesystem->mkdir($destinationPath);
        }

        $file->move($destinationPath, $fileName);

        $fileFullName = "$destinationPath/$fileName";

        $this->entityManager->getConnection()->getConfiguration()->setSQLLogger(null);

        $spreadsheet = PhpOffice\PhpSpreadsheet\IOFactory::load($fileFullName);

        $this->filesystem->remove($fileFullName);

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
                            $nameArray = $this->FIOAnalyzerHelper->fioNormalizer($cell->getValue());
                            $contact->setFirstName($nameArray["first_name"]);
                            $contact->setLastName($nameArray["last_name"]);
                            $contact->setMiddleName($nameArray["middle_name"]);
                        }
                        break;
                    }
                    case $this->columnMap["phones"]:
                    {
                        $phoneNumbers = explode(",", $cell->getValue());
                        $phoneNumbers = array_map("trim", $phoneNumbers);


                        foreach ($phoneNumbers as $number) {
                            $pn = PhoneNumberUtil::getInstance()->parse($number, "RU"); // TODO: Пока только Россия.

                            $contactDetails = new Entity\ContactDetails(
                                $contact,
                                ContactDetailsType::PHONE,
                                PhoneNumberUtil::getInstance()->format($pn, PhoneNumberFormat::E164)
                            );
                            $contactDetails->setLabel("Мобильный");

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

            $this->entityManager->persist($contact);

            if (($i % $batchSize) === 0) {
                $this->entityManager->flush();
            }

            $i++;

            $rowIterator->next();
        }
        //</editor-fold>

        // Сохранять объекты, которые не составляли целую партию
        $this->entityManager->flush();

        $output->write([
            "total" => $total
        ]);
    }

    /**
     * @param string $name
     *
     * @return \App\Entity\ContactTag
     */
    private function getTag(string $name): Entity\ContactTag
    {
        if (key_exists($name, $this->tags)) {
            return $this->tags[$name];
        }

        $contactTag = $this->entityManager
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
