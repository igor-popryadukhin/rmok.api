<?php


namespace Src\MessageHandler;

use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use PhpOffice as PhpOffice;
use Src\DTO\ContactItemDTO;
use Src\Entity as Entity;
use Src\Message\ExportContact;
use Src\Service\SSENotification;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

/**
 * Class ExportContactHandler
 * Экспорт контактов
 *
 * @package Src\MessageHandler
 */
final class ExportContactHandler implements MessageHandlerInterface
{

    private EntityManagerInterface $entityManager;
    private SSENotification $SSENotification;
    private string $projectDir;
    private $lastWriteTime;
    private array $colorCollection = [];

    /**
     * @param \Doctrine\ORM\EntityManagerInterface          $entityManager
     * @param \Src\Service\SSENotification                  $SSENotification
     * @param \Symfony\Component\HttpKernel\KernelInterface $kernel
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        SSENotification        $SSENotification,
        KernelInterface        $kernel
    )
    {
        $this->entityManager = $entityManager;
        $this->SSENotification = $SSENotification;
        $this->projectDir = $kernel->getProjectDir();

        $this->lastWriteTime = microtime(true);
    }

    /**
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     */
    public function __invoke(ExportContact $message)
    {
        $user = $this->entityManager
            ->getRepository(Entity\User::class)
            ->find($message->getUserId());

        if (!$user instanceof Entity\User) {
            throw new UnrecoverableMessageHandlingException("User not found");
        }

        // Установи часовой пояс по умолчанию для всех функций даты/времени в скрипте
        // Часовой пояс пользователя, который инициировал процесс.
        date_default_timezone_set($user->getTimezone()->getName());

        try {
            $this->export($message, $user);
        } catch (Exception $exception) {
            $this->SSENotification->emit("contacts-export-process", [
                "message" => "В процессе экспорта произошла ошибка.",
                "status" => "failure"
            ], $user->getId());

            // Ней позволяй задаче повторяться при сбое!
            throw new UnrecoverableMessageHandlingException($exception->getMessage(), $exception->getCode(), $exception->getPrevious());
        } finally {
            gc_collect_cycles();
        }
    }

    /**
     * @param \Src\Message\ExportContact $message
     * @param \Src\Entity\User           $user
     *
     * @return void
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     */
    private function export(ExportContact $message, Entity\User $user)
    {
        $spreadsheet = new PhpOffice\PhpSpreadsheet\Spreadsheet();
        $workSheet = $spreadsheet->getActiveSheet();

        // Формирую заголовок
        $workSheet->fromArray([
            "ФИО *",
            "Номера *",
            "Теги",
            "Проект",
            "Результат",
            "Город",
            "Регион",
            "Адрес",
            "Примечание",
            "Менеджер",
            "Временная зона",
            "Дата создания",
        ])->getStyle("A1:L1")
            ->getFont()
            ->setBold(true);

        $paginator = $this->entityManager
            ->getRepository(Entity\Contact::class)
            ->findContacts($message->getParams());

        $total = $paginator->count();
        $iterator = $paginator->getQuery()->toIterable();

        $rowIndex = 2;
        $position = 0;
        while ($iterator->valid()) {
            $item = $iterator->current();

            $this->processItem($item, $workSheet, $rowIndex++);
            $this->progress(++$position, $total, $user->getId());

            $iterator->next();

            unset($item);
        }

        // Автоматическое вычисление ширины столбцов.
        $workSheet->getColumnDimension("A")->setAutoSize(true);
        $workSheet->getColumnDimension("B")->setAutoSize(true);
        $workSheet->getColumnDimension("C")->setAutoSize(true);
        $workSheet->getColumnDimension("D")->setAutoSize(true);
        $workSheet->getColumnDimension("E")->setAutoSize(true);
        $workSheet->getColumnDimension("F")->setAutoSize(true);
        $workSheet->getColumnDimension("G")->setAutoSize(true);
        $workSheet->getColumnDimension("H")->setAutoSize(true);
        $workSheet->getColumnDimension("J")->setAutoSize(true);
        $workSheet->getColumnDimension("K")->setAutoSize(true);
        $workSheet->getColumnDimension("L")->setAutoSize(true);

        $this->SSENotification->emit("contacts-export-process", [
            "message" => "Подготовка файла...",
            "status" => "writing",
        ], $user->getId());

        $fileName = $this->writeToFile($spreadsheet, $user->getId(), $message->getFormat());
        // Сообщить клиенту о завершении операции формирования отчёта.
        $this->SSENotification->emit("contacts-export-process", [
            "message" => "Процесс завершён успешно.",
            "status" => "success",
            "url" => "/contacts/export/download/$fileName"
        ], $user->getId());

        // Очистка книги из памяти
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet, $workSheet);

    }

    /**
     * @param \Src\DTO\ContactItemDTO                       $item
     * @param \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $workSheet
     * @param int                                           $rowIndex
     *
     * @return void
     */
    private function processItem(
        ContactItemDTO $item,
        PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $workSheet,
        int $rowIndex
    )
    {
        $normalized = $this->normalize($item);

        $rgba = strtoupper(ltrim(($item->getStatusColor() ?? "#000000F5"), "#"));
        if (strlen($rgba) == 6) {
            $rgba = "FF" . $rgba;
        } else {
            $rgba = substr($rgba, 6, 8) . substr($rgba, 0, 6);
        }

        $workSheet
            ->fromArray($normalized, null, "A$rowIndex")
            ->getStyle("E$rowIndex")
            ->getFont()
            ->setColor($this->colorInstance($rgba));

        // Задаю тип ячейкам
        foreach ($normalized as $column => $item) {
            $workSheet->getCellByColumnAndRow($column + 1, $rowIndex)
                ->setDataType(PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        }

        unset($normalized);
    }

    /**
     * Записывает книгу на диск.
     *
     * @param \PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet
     * @param int                                   $user_id
     * @param string                                $format
     *
     * @return string
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     */
    private function writeToFile(
        PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet,
        int                                  $user_id,
        string                               $format
    ):string
    {
        $path = sprintf(
            "%s/data/exports/contacts/%s",
            $this->projectDir, $user_id
        );

        $filesystem = new Filesystem();
        if (!$filesystem->exists($path)) {
            $filesystem->mkdir($path);
        }

        // Имя файла
        $fileName = sprintf("%s.%s", uniqid("contacts_", true), $format);
        $pFilename = "$path/$fileName";

        // Сохраняю файл.
        $writer = PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, ucfirst(strtolower($format)));
        $writer->save($pFilename);

        return $fileName;
    }

    /**
     * Нормализует данные.
     *
     * @param \Src\DTO\ContactItemDTO $item
     *
     * @return array
     */
    private function normalize(ContactItemDTO $item): array
    {
        $arr[] = $item->getName() ?? "Без имени";
        $arr[] = $item->getPhones();
        $arr[] = $item->getTags();
        $arr[] = $item->getProjectName();
        $arr[] = $item->getStatusName();
        $arr[] = $item->getCity();
        $arr[] = $item->getRegion();
        $arr[] = $item->getAddress();
        $arr[] = $item->getNotes();
        $arr[] = (join(" ", [
            $item->getOwnerLastName(),
                $item->getOwnerFirstName(),
                $item->getOwnerMiddleName()
            ])) ?? "—";

        if ($item->getTimezone() instanceof DateTimeZone) {
            $arr[] = $item->getTimezone()->getName();
        } else {
            $arr[] = null;
        }

        $arr[] = $item->getCreatedAt()->format("Y.m.d H:i:s");

//        if ($item->getLastCallAt() instanceof \DateTime) {
//            $arr[] = $item->getLastCallAt()->format("Y.m.d H:i:s");
//        } else {
//            $arr[] = "—";
//        }


        return $arr;
    }

    /**
     * @param int $position
     * @param int $total
     * @param int $user_id
     */
    private function progress(int $position, int $total, int $user_id)
    {
        if ($position == $total){
            $this->sendProgress($position, $total, 100, $user_id);
            return;
        }

        $percent = round(($position * 100) / $total);
        $timeInterval = round((microtime(true) - $this->lastWriteTime));
        if ($timeInterval > 0.5) {
            $this->lastWriteTime = microtime(true);
            $this->sendProgress($position, $total, $percent, $user_id);
        }
    }

    /**
     * @param $position
     * @param $total
     * @param $percent
     * @param $user_id
     */
    private function sendProgress($position, $total, $percent, $user_id)
    {
        $this->SSENotification->emit("contacts-export-process", [
            "message" => "$position / $total",
            "status" => "progress",
            "total" => $total,
            "position" => $position,
            "percent" => $percent,
        ], $user_id);
    }

    /**
     * Создаёт объект класса PhpOffice\PhpSpreadsheet\Style\Color и возвращает его.
     * Повторные вызовы функции с одинаковыми аргументами не создаёт новые экземпляры.
     *
     * @param string|null $argb
     *
     * @return \PhpOffice\PhpSpreadsheet\Style\Color
     */
    private function colorInstance(?string $argb): PhpOffice\PhpSpreadsheet\Style\Color
    {
        if (!array_key_exists($argb, $this->colorCollection)) {
            $this->colorCollection[$argb] = new PhpOffice\PhpSpreadsheet\Style\Color($argb);
        }
        return $this->colorCollection[$argb];
    }
}
