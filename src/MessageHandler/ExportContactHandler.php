<?php


namespace Src\MessageHandler;

ini_set('memory_limit', '-1');

use DatePeriod;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Exception;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Src\DBAL\TaskStateType;
use Src\Entity as Entity;
use Src\Message\ExportContact;
use Src\Message\SystemNotification;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DispatchAfterCurrentBusStamp;

/**
 * Class ExportContactHandler
 * Экспорт контактов
 *
 * @package Src\MessageHandler
 */
final class ExportContactHandler implements MessageHandlerInterface
{

    // Стили для таблиц
    protected array $style = [
        // Стили для шапки таблицы
        'header' => [
            // Выравнивание
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            // Заполнение цветом
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['argb' => '00CFCFCF'],
            ]
        ],
    ];

    // Ширина колонки 1px == 0.1428
    protected array $colWidth = [
        '100' => 14.28,
        '150' => 21.42,
        '200' => 28.56,
        '260' => 37.128,
        '300' => 42.84,
        '350' => 49.98
    ];

    protected array $data = [];

    // Директория загрузки файла
    protected string $uploadDir;

    // Расширение файла
    protected string $fileExt;

    // Параметры фильтрации
    protected array $params;

    // Счетчик контактов
    protected int $contactCounter = 0;

    protected ?Spreadsheet $spreadsheet = null;

    private ?EntityManagerInterface $entityManager;

    private MessageBusInterface $messageBus;

    public function __construct(
        EntityManagerInterface $entityManager,
        MessageBusInterface    $messageBus
    )
    {
        $this->entityManager = $entityManager;
        $this->messageBus = $messageBus;
        $this->spreadsheet = new Spreadsheet();

//        if ($_ENV["REDIS_URL"]) {
//            $cacheRedis = new RedisAdapter(
//                RedisAdapter::createConnection($_ENV["REDIS_URL"]),
//                $namespace = '',
//                $defaultLifetime = 600 // 10 мин
//            );
//            $cache = new Psr16Cache($cacheRedis);
//            Settings::setCache($cache);
//        }
    }

    public function __invoke(ExportContact $message)
    {
        try {
            $this->uploadDir = $message->getUploadDir();
            $this->fileExt = $message->getFileExt();
            $this->params = $message->getParams();
            $exportData = $this->exportContact();
            $file = null;

            if ($this->fileExt === "excel") {
                $file = $exportData->contactXlsx();
            } elseif ($this->fileExt === "csv") {
                $file = $exportData->contactCsv();
            }

            $message = new SystemNotification(
                sprintf("Файл сформирован! Экспортировано %d контакт(ов).", $this->contactCounter),
                $message->getOriginator()
            );
            $message->setUrl($file);
            $message->setLinkType("file");

            $this->messageBus->dispatch(
                (new Envelope($message))->with(new DispatchAfterCurrentBusStamp())
            );

        } catch (\PhpOffice\PhpSpreadsheet\Writer\Exception | Exception $e) {
            throw $e;
        }
    }

    /**
     * Подготовка данных
     *
     * @return ExportContactHandler
     */
    private function exportContact(): ExportContactHandler
    {
        $collector[] = [
            'Контакт',
            'Направление вызова',
            'Телефон, на который звонили',
            'Комментарий',
            'Регион',
            'Город',
            'Адрес',
            'Описание организации',
            'Дата',
            'Статус события',
            'Сотрудник'
        ];

        $contactIterator = $this->getContactIterator($this->params);

        $batchSize = 20;
        $i = 1;
        $contactCounter = 0;
        $entities = [];

        while ($contactIterator->valid()) {
            $contact = $contactIterator->current();
            $entities[] = $contact;

            $collector[] = [
                $contact->getLastName() . ' ' . $contact->getFirstName() . ' ' . $contact->getMiddleName(),
                $contact->getRegion(),
                implode(", ", $contact->getPhones()->map(function (Entity\ContactPhone $contactPhone) {
                    return $contactPhone->getRaw();
                })->toArray()),
                "",
                $contact->getRegion(),
                $contact->getCity(),
                $contact->getAddress(),
                "",
                $contact->getCreatedAt(),
                "",
                $contact->getOwner()->getLastName() . ' ' . $contact->getOwner()->getFirstName() . ' ' . $contact->getOwner()->getMiddleName()
            ];

            ++$contactCounter;

            if ((++$i % $batchSize) === 0) {
                $this->entityManager->clear();

                // Уничтожаю обработанные объекты.
                foreach ($entities as $key => $item) {
                    unset($entities[$key]);
                }
            }
            $contactIterator->next();
        }

        $this->data = $collector;
        $this->contactCounter = $contactCounter;
        $this->entityManager->clear();

        return $this;
    }

    /**
     * Генерация файла в формате xlsx
     *
     * @return false|string
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     * @throws Exception
     */
    private function contactXlsx()
    {

        $this->spreadsheet->createSheet();
        $this->spreadsheet->setActiveSheetIndex(0)->setTitle("Контакты")
            ->fromArray($this->data)
            ->freezePane('A2');

        $sheet = $this->spreadsheet->getActiveSheet();
        $sheet->setSelectedCell("A1");

        // Устанавливаем стили листа
        $sheet->getColumnDimension("A")->setWidth($this->colWidth['260']);
        $sheet->getColumnDimension("B")->setWidth($this->colWidth['260']);
        $sheet->getColumnDimension("C")->setWidth($this->colWidth['200']);
        $sheet->getColumnDimension("D")->setWidth($this->colWidth['150']);
        $sheet->getColumnDimension("E")->setWidth($this->colWidth['200']);
        $sheet->getColumnDimension("F")->setWidth($this->colWidth['150']);
        $sheet->getColumnDimension("G")->setWidth($this->colWidth['150']);
        $sheet->getColumnDimension("H")->setWidth($this->colWidth['150']);
        $sheet->getColumnDimension("I")->setWidth($this->colWidth['150']);
        $sheet->getColumnDimension("J")->setWidth($this->colWidth['150']);
        $sheet->getColumnDimension("K")->setWidth($this->colWidth['150']);

        $hColumn = $sheet->getHighestColumn();
        $sheet->getStyle('A1:' . $hColumn . '1')->applyFromArray($this->style['header']);

        // Перенос по словам
        $hRow = $sheet->getHighestRow();
        // Phones
        $sheet->getStyle('C2:C' . $hRow)->getAlignment()->setWrapText(true);
        // Comments
        $sheet->getStyle('D2:D' . $hRow)->getAlignment()->setWrapText(true);
        // Адрес
        $sheet->getStyle('G2:G' . $hRow)->getAlignment()->setWrapText(true);

        $writer = new Xlsx($this->spreadsheet);
        $writer->setPreCalculateFormulas(false);

        // Имя файла с датой
        $fileName = "Contacts_" . (new DateTime("NOW"))->format('dmY_Hi') . ".xlsx";
        $excelFilepath = $this->uploadDir . "/contacts_export/" . $fileName;

        $writer->save($excelFilepath);

        // Чистим память
        $this->spreadsheet->disconnectWorksheets();
        unset($this->spreadsheet);

        return $fileName;
    }

    /**
     * Генерация файла в формате csv
     *
     * @return false|string
     * @throws Exception
     */
    private function contactCsv()
    {
        $this->spreadsheet->createSheet();
        $this->spreadsheet->setActiveSheetIndex(0)->fromArray($this->data);

        $sheet = $this->spreadsheet->getActiveSheet();
        $sheet->setSelectedCell("A1");

        $writer = new Csv($this->spreadsheet);
        $writer->setPreCalculateFormulas(false);

        // Имя файла с датой
        $fileName = "Contacts_" . (new DateTime("NOW"))->format('dmY_Hi') . ".csv";
        $excelFilepath = $this->uploadDir . '/contacts_export/' . $fileName;
        $writer->save($excelFilepath);

        // Чистим память
        $this->spreadsheet->disconnectWorksheets();
        unset($this->spreadsheet);

        return $fileName;
    }

    /**
     * @param array $params
     *
     * @return iterable
     */
    private function getContactIterator(array $params): iterable
    {
        $contact_ids = (array)($params["contact_ids"] ?? []);
        $task = $params["task"] ?? null;
        $project_id = (integer)($params["project_id"] ?? 0);
        $last_call_at = $params["last_call_at"] ?? null;
        $calling = $params["calling"] ?? null;
        $created_at = $params["created_at"] ?? null;
        $status_ids = (array)($params["status_ids"] ?? []);
        $tag_ids = (array)($params["tag_ids"] ?? []);

        $qb = $this->entityManager->createQueryBuilder()
            ->select("c")
            ->from(Entity\Contact::class, "c");

        // ID контактов
        if (count($contact_ids) >= 1) {
            $qb = $qb->andWhere($qb->expr()->in("c.id", ":id"))
                ->setParameter("id", $contact_ids);
        }

        // Задачи
        if (!empty($task)) {
            $available_task_arguments = ["available", "unavailable", "overdue", "not_overdue"];

            if (!in_array($task, $available_task_arguments)) {
                throw new InvalidArgumentException(sprintf("Invalid argument \"%s\", available arguments [%s]", $params->task, implode(", ", $available_task_arguments)));
            }

            $qb = $qb->leftJoin("c.tasks", "tasks");

            if ($task == "available") {

                // Выбрать контакты у которых есть задачи
                $qb = $qb
                    ->andWhere("(c.tasks is not empty AND tasks.state = :state)")
                    ->setParameter("state", TaskStateType::convert("pending"));
            } elseif ($task == "unavailable") {

                // Выбрать контакты у которых нет задач
                $qb = $qb->andWhere("c.tasks is empty");
            } elseif ($task == "overdue") {

                // Выбрать контакты с просроченными задачами и статусом pending
                $qb = $qb
                    ->andWhere("(tasks.planned_for < :task_planned_for AND tasks.state = :state)")
                    ->setParameter("task_planned_for", new DateTime())
                    ->setParameter("state", TaskStateType::convert("pending"));

            } elseif ($task == "not_overdue") {

                // Выбрать контакты с не просроченными задачами и статусом pending
                $qb = $qb
                    ->andWhere("(tasks.planned_for > :task_planned_for AND tasks.state = :state)")
                    ->setParameter("task_planned_for", new DateTime())
                    ->setParameter("state", TaskStateType::convert("pending"));
            }
        }

        // Фильтрация по проектам.
        if ($project_id > 0) {
            $qb = $qb->andWhere("c.project = :project_id")
                ->setParameter("project_id", $project_id);
        }

        // По последнему прозвону
        if ($last_call_at instanceof DatePeriod) {
            $qb->andWhere($qb
                ->expr()
                ->between("c.last_call_at", ":contact_start_last_call_at", ":contact_end_last_call_at")
            )->setParameter("contact_start_last_call_at", $last_call_at->getStartDate())
                ->setParameter("contact_end_last_call_at", $last_call_at->getEndDate());
        }

        // Факт прозвона.
        if (is_bool($calling)) {
            if ($calling) {
                // Опционально выбираем все, у которых нет NULL, принципиально отличается от предыдущего условия
                $qb->andWhere($qb->expr()->isNotNull("c.last_call_at"));
            } else {
                // Если по контакту не было совершено ни одного звонка, в базе данных будет значение NULL
                // Опционально выбираем все, у которых есть NULL
                $qb->andWhere($qb->expr()->isNull("c.last_call_at"));
            }
        }

        // Дата создания контакта (период создания контакта)
        if ($created_at instanceof DatePeriod) {
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("c.created_at", ":contact_start_created_at", ":contact_end_created_at")
                )->setParameter("contact_start_created_at", $created_at->getStartDate())
                ->setParameter("contact_end_created_at", $created_at->getEndDate());
        }

        // Фильтрация по статусам
        if (count($status_ids) > 0) {
            $qb = $qb
                ->andWhere($qb->expr()->in("c.last_status", ":status_ids"))
                ->setParameter("status_ids", $status_ids);
        }

        // Выбрать все контакты, которые содержат указанные теги
        if (count($tag_ids) > 0) {
            if (in_array(0, $tag_ids)) {
                // Все контакты без тегов
                $sub = $this->entityManager->createQueryBuilder()
                    ->select("t")
                    ->from(Entity\ContactTag::class, "t")
                    ->innerJoin('t.tags', 'tags')
                    ->andWhere('t.id = c.id');
                $qb = $qb->andWhere($qb->expr()->not($qb->expr()->exists($sub->getDQL())));
            } else {
                $qb = $qb
                    ->leftJoin("c.tags", "c_tags")
                    ->andWhere($qb->expr()->in("c_tags.id", ":tags"))
                    ->setParameter("tags", $tag_ids);
            }
        }

        return $qb->getQuery()->toIterable();
    }
}
