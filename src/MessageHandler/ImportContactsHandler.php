<?php

namespace Src\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use Exception;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Psr\Log\LoggerInterface;
use Src\Classes\FIOAnalyzerHelper;
use Src\Entity as Entity;
use Src\Exception\Http\MimeTypeException;
use Src\Message\ImportContact;
use Src\Message\SystemNotification;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DispatchAfterCurrentBusStamp;


/**
 * Передача контактов другому пользователю.
 */
final class ImportContactsHandler implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;
    private MessageBusInterface $messageBus;
    private LoggerInterface $logger;

    public function __construct(
        EntityManagerInterface $entityManager,
        MessageBusInterface    $messageBus,
        LoggerInterface        $logger
    )
    {
        $this->entityManager = $entityManager;
        $this->messageBus = $messageBus;
        $this->logger = $logger;
    }

    /**
     * @param ImportContact $message
     *
     * @throws MimeTypeException
     */
    public function __invoke(ImportContact $message)
    {
        $this->entityManager->getConnection()->getConfiguration()->setSQLLogger(null);

        $owner = $this->entityManager->getRepository(Entity\User::class)->find($message->getUser()->getId());

        $uploadedFile = $message->getFileName();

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

                    $contact = new Entity\Contact();
                    $contact->setFirstName($importData["first_name"]);
                    $contact->setLastName($importData["last_name"]);
                    $contact->setMiddleName($importData["middle_name"]);
                    $contact->setNotes($importData["notes"]);
                    $contact->setCity($importData["city"]);
                    $contact->setRegion($importData["region"]);
                    $contact->setAddress($importData["address"]);

                    $contact->setOwner($message->getUser());
                    $contact->setOrganization($owner->getOrganization());
                    $contact->setProject($owner->getProject());

                    foreach ($importData["phones"] as $item) {

                        $number = PhoneNumberUtil::getInstance()->parse($item["value"], "RU");

                        $contactPhone = new Entity\ContactPhone();
                        $contactPhone->setRaw(PhoneNumberUtil::getInstance()->format($number, PhoneNumberFormat::E164));
                        $contactPhone->setCountryCode("RU");
                        $contactPhone->setCountryCallingCode($number->getCountryCode());
                        $contactPhone->setInternational(PhoneNumberUtil::getInstance()->format($number, PhoneNumberFormat::INTERNATIONAL));
                        $contactPhone->setLabel(empty(!$item["label"]) ? $item["label"] : null);
                        $contactPhone->setContact($contact);

                        $this->entityManager->persist($contactPhone);
                    }
                    $this->entityManager->persist($contact);
                    if (($key % $batchSize) === 0) {
                        $this->entityManager->flush();
                    }
                    $countInsertRow++;
                } catch (Exception $exception) {
                    $this->logger->critical($exception->getMessage(), $exception->getTrace());
                }
            }
            $this->entityManager->flush();

            $message = new SystemNotification(
                sprintf("Импортировано %d контакт(ов).", $countInsertRow),
                $message->getUser()->getId()
              );

            $this->messageBus->dispatch(
                (new Envelope($message))->with(new DispatchAfterCurrentBusStamp())
            );

        } catch (Exception $e) {
            throw new MimeTypeException($e->getMessage());
        }
    }
}
