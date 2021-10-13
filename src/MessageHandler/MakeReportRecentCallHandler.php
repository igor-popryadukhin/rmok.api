<?php

namespace Src\MessageHandler;

use DatePeriod;
use DateTime;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use PhpOffice as PhpOffice;
use Src\DBAL\ReportType;
use Src\Entity as Entity;
use Src\Message\MakeReportRecentCall;
use Src\Service\SSENotification;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Traversable;

/**
 *
 */
final class MakeReportRecentCallHandler implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;
    private SSENotification $SSENotification;
    private string $projectDir;
    private DateTimeZone $userTimeZone;
    private DateTimeZone $tzUTC;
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
        $this->tzUTC = new DateTimeZone("UTC");
        $this->entityManager = $entityManager;
        $this->SSENotification = $SSENotification;
        $this->projectDir = $kernel->getProjectDir();
    }

    /**
     * @param \Src\Message\MakeReportRecentCall $message
     *
     * @throws \Doctrine\DBAL\Exception
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     * @throws \Exception
     */
    public function __invoke(MakeReportRecentCall $message)
    {
        $owner = $this->entityManager
            ->getRepository(Entity\User::class)
            ->find($message->getUserId());
        $this->userTimeZone = $owner->getTimezone();

        $spreadsheet = new PhpOffice\PhpSpreadsheet\Spreadsheet();
        $workSheet = $spreadsheet->getActiveSheet();

        // Формирую заголовок
        $workSheet->fromArray([
            "Дата звонка",
            "Время звонка",
            "Клиент",
            "Номера",
            "Направление",
            "Результат",
            "Комментарий",
            "Проект",
            "Теги",
            "Город",
            "Регион",
            "Продолжительность звонка",
            "Длительность сессии",
            "Менеджер",
        ])->getStyle("A1:N1")
            ->getFont()
            ->setBold(true);

        $rowIndex = 2;
        $iterator = $this->fetchHistory($message, $owner);
        while ($iterator->valid()) {
            $item = $iterator->current();

           $this->normalize($item);

            $workSheet->fromArray([
                $item["date"],
                $item["time"],
                $item["contact_full_name"],
                $item["phones"],
                $item["direction"],
                $item["status_name"],
                $item["comment"],
                $item["project"],
                $item["tags"],
                $item["city"],
                $item["region"],
                $item["call_duration"],
                $item["session_duration"],
                $item["manager_full_name"],
            ], null, "A$rowIndex")
                ->getStyle("E$rowIndex")
                ->getFont()
                ->setColor($this->colorInstance($item["status_color"]));

            $rowIndex++;
            $iterator->next();

            unset($item);
        }

        // Автоматическое вычисление ширины столбцов.
        foreach (range("A", "N") as $column) {
            $workSheet
                ->getColumnDimension($column)
                ->setAutoSize(true);
        }

        $path = sprintf(
            "%s/data/reports/%s",
            $this->projectDir, $message->getUserId()
        );

        $filesystem = new Filesystem();
        if (!$filesystem->exists($path)) {
            $filesystem->mkdir($path);
        }

        // Имя файла
        $fileName = sprintf("%s.%s", uniqid("report_", true), $message->getParameter("format"));
        $pFilename = "$path/$fileName";

        // Сохраняю файл.
        $writer = PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, ucfirst(strtolower($message->getParameter("format", "xlsx"))));
        $writer->save($pFilename);

        // Сохраняю в базу данных информацию о файле.
        $report = new Entity\Report($owner, $fileName, ReportType::RECENT_CALLS);
        $this->entityManager->persist($report);
        $this->entityManager->flush();
        $this->entityManager->clear();

        // Сообщить клиенту о завершении операции формирования отчёта.
        if ($owner->isOnline()) {
            $this->SSENotification->emit("report-created", [], $owner->getId());
        }

        // Очистка книги из памяти
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet, $report);

        gc_collect_cycles();
    }

    /**
     * Нормализует данные.
     *
     * @param array $item Массив нормализованных данных.
     *
     * @return void
     */
    private function normalize(array &$item): void
    {
        $rgba = strtoupper(ltrim($item["status_color"], "#"));
        if (strlen($rgba) == 6) {
            $rgba = "FF" . $rgba;
        } else {
            $rgba = substr($rgba, 6, 8) . substr($rgba, 0, 6);
        }
        $item["status_color"] = $rgba;

        $created_at = DateTime::createFromFormat("Y-m-d H:i:s", $item["created_at"], $this->tzUTC);
        $created_at->setTimezone($this->userTimeZone);
        // $item["created_at"] = $created_at->format("Y.m.d H:i");
        $item["date"] = $created_at->format("Y.m.d");
        $item["time"] = $created_at->format("H:i");
        unset($created_at);

        $direction = "";
        switch ((int)$item["direction"]) {
            case 1:
            {
                $direction = "Входящий";
                break;
            }
            case 2:
            {
                $direction = "Исходящий";
                break;
            }
        }
        $item["direction"] = $direction;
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


    /**
     * Вернёт итератор.
     *
     * @param \Src\Message\MakeReportRecentCall $message
     * @param \Src\Entity\User                  $user
     *
     * @return \Traversable
     * @throws \Doctrine\DBAL\Exception
     */
    private function fetchHistory(MakeReportRecentCall $message, Entity\User $user): Traversable
    {
        $organization_id = $user->getOrganization()->getId();

        $fields = [
            "TRIM(CONCAT_WS(' ', c.last_name, c.first_name, c.middle_name))" => "contact_full_name",
            "TRIM(CONCAT_WS(' ', u.last_name, u.first_name, u.middle_name))" => "manager_full_name",
            "c.city" => "city",
            "c.region" => "region",
            "GROUP_CONCAT(DISTINCT ct.name SEPARATOR ', ')" => "tags",
            "GROUP_CONCAT(DISTINCT cp.international SEPARATOR ', ')" => "phones",
            "s.name" => "status_name",
            "sg.color" => "status_color",
            "ch.comment" => "comment",
            "p.name" => "project",
            "ch.direction" => "direction",
            "TIMEDIFF(ch.call_end_time, ch.call_start_time)" => "call_duration",
            "TIMEDIFF(ch.session_end_time, ch.session_start_time)" => "session_duration",
            "TIMEDIFF(TIMEDIFF(ch.session_end_time, ch.session_start_time), TIMEDIFF(ch.call_end_time, ch.call_start_time))" => "listens_beeps",
            "ch.created_at" => "created_at",
        ];

        $whereCollection = [];
        $whereCollection[] = "ch.organization_id = $organization_id";

        if ($message->getParameter("period") instanceof DatePeriod) {
            /** @var \DatePeriod $period */
            $period = $message->getParameter("period");

            $start = $period->getStartDate();
            $start->setTimezone($this->userTimeZone);

            $end = $period->getEndDate();
            $end->setTimezone($this->userTimeZone);

            $whereCollection[] = sprintf("ch.created_at BETWEEN '%s' AND '%s'",
                $start->format("Y-m-d H:i:s"),
                $end->format("Y-m-d H:i:s")
            );
        }

        $only_project = ""; // Последний статус контакта в проекте
        // Проект
        if ($message->hasParameter("project_id")) {
            // $whereCollection[] = sprintf("ch.project_id = %d", $input->getParameter('project_id'));
            $only_project = sprintf("AND ch_sq.project_id = %d", $message->getParameter("project_id"));
        }

        // Владелец
        if ($message->hasParameter("owner_id")) {
            $whereCollection[] = sprintf("ch.owner_id = %d", $message->getParameter("owner_id"));
        }

        // Группа пользователя. (В прошедшем времени)
        // * В прошедшем времени - это когда в историю записали ID группы, а пользователь был перемещён в другую.
        if ($message->hasParameter("user_group_id")) {
            $whereCollection[] = sprintf("ch.user_group_id = %d", $message->getParameter('user_group_id'));
        }

        // Статусы
        if (count($message->getParameter("status_ids", [])) > 0) {
            $whereCollection[] = sprintf("ch.status_id IN (%s)", join(",", $message->getParameter("status_ids")));
        }

        // Теги
        if (count($message->getParameter("tag_ids", [])) > 0) {
            $whereCollection[] = sprintf("ctt.tag_id IN (%s)", join(",", $message->getParameter("tag_ids")));
        }

        // Дата создания контакта
        if ($message->getParameter("contact_created_at") instanceof DatePeriod) {
            /** @var \DatePeriod $contactCreatedAt */
            $contactCreatedAt = $message->getParameter("contact_created_at");

            $start = $contactCreatedAt->getStartDate();
            $start->setTimezone($this->userTimeZone);

            $end = $contactCreatedAt->getEndDate();
            $end->setTimezone($this->userTimeZone);

            $whereCollection[] = sprintf("c.created_at BETWEEN '%s' AND '%s'",
                $start->format("Y-m-d H:i:s"),
                $end->format("Y-m-d H:i:s")
            );
        }

        // Сортировка
        if ($message->hasParameter("order_by")) {
            switch ($message->getParameter("order_by")) {
                case "created_at":
                    $orderBy = "ch.id"; // Можно было бы использовать ch.created_at но это очень медленно
                    break;
                case "contact":
                    $orderBy = "contact_full_name";
                    break;
                case "result":
                    $orderBy = "ch.status_result";
                    break;
                case "comment":
                    $orderBy = "ch.comment";
                    break;
                case "call_duration":
                    $orderBy = "call_duration";
                    break;
                case "session_duration":
                    $orderBy = "session_duration";
                    break;
                case "manager":
                    $orderBy = "manager_full_name";
                    break;
                default:
                    $orderBy = "ch.id";
                    break;
            }
        } else {
            $orderBy = "ch.id";
        }
        $orderBy .= $message->getParameter("order_direction") ? " " . $message->getParameter("order_direction") : " DESC";

        $where = join(" AND ", $whereCollection);

        $sr = [];
        foreach ($fields as $l => $r) {
            $sr[] = sprintf("%s AS %s", $l, $r);
        }
        $select = join(", ", $sr);

        $sql = "
            SELECT $select
            FROM (SELECT MAX(ch_sq.id) AS ch_id FROM contacts_history ch_sq WHERE (ch_sq.organization_id = $organization_id $only_project) GROUP BY ch_sq.contact_id) maxch 
                JOIN contacts_history ch ON maxch.ch_id = ch.id 
                LEFT JOIN users u ON u.id = ch.creator_id
                LEFT JOIN projects p ON p.id = ch.project_id
                LEFT JOIN contacts c ON c.id = ch.contact_id
                LEFT JOIN contacts_phones cp ON cp.contact_id = ch.contact_id
                LEFT JOIN contacts_to_tags ctt ON ctt.contact_id = ch.contact_id
                LEFT JOIN contacts_tags ct ON ct.id = ctt.tag_id
                LEFT JOIN statuses s ON s.id = ch.status_id
                LEFT JOIN statuses_groups sg ON sg.id = s.group_id
            WHERE $where 
            GROUP BY ch.id
            ORDER BY $orderBy
        ";

        return $this->entityManager
            ->getConnection()
            ->executeQuery($sql)
            ->iterateAssociative();
    }
}
