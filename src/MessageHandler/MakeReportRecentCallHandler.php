<?php

namespace Src\MessageHandler;

use DatePeriod;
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
    private DateTimeZone $timezone;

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
    }

    /**
     * @param \Src\Message\MakeReportRecentCall $message
     *
     * @throws \Doctrine\DBAL\Exception
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     */
    public function __invoke(MakeReportRecentCall $message)
    {
        $owner = $this->entityManager->getRepository(Entity\User::class)->find($message->getUserId());
        $this->timezone = $owner->getTz() ?? new DateTimeZone("UTC");

        $spreadsheet = new PhpOffice\PhpSpreadsheet\Spreadsheet();
        $workSheet = $spreadsheet->getActiveSheet();

        // Формирую заголовок
        $workSheet->fromArray([
            "Дата/Время",
            "Клиент",
            "Результат",
            "Комментарий",
            "Продолжительность звонка",
            "Длительность сессии",
            "Менеджер",
        ])->getStyle("A1:G1")
            ->getFont()
            ->setBold(true);

        $rowIndex = 2;
        $iterator = $this->fetchHistory($message, $owner);
        while ($iterator->valid()) {
            $item = $iterator->current();

            $rgb = strtoupper(ltrim($item["status_color"], "#"));
            if (strlen($rgb) == 6) {
                $rgb = "FF" . $rgb;
            } else {
                $rgb = substr($rgb, 6, 8) . substr($rgb, 0, 6);
            }

            $workSheet->fromArray([
                $item["created_at"],
                $item["contact_full_name"],
                $item["status_name"],
                $item["comment"],
                $item["call_duration"],
                $item["session_duration"],
                $item["manager_full_name"],
            ], null, "A$rowIndex")
                ->getStyle("C$rowIndex")
                ->getFont()
                ->setColor(new PhpOffice\PhpSpreadsheet\Style\Color($rgb));

            $rowIndex++;
            $iterator->next();

            unset($item);
        }

        // Автоматическое вычисление ширины столбцов.
        foreach (range("A", "G") as $column) {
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
        unset($spreadsheet);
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
            "TRIM(CONCAT(c.first_name,  ' ', c.last_name, ' ', c.middle_name))" => "contact_full_name",
            "TRIM(CONCAT(u.first_name,  ' ', u.last_name, ' ', u.middle_name))" => "manager_full_name",
            "s.name" => "status_name",
            "sg.color" => "status_color",
            "ch.comment" => "comment",
            "TIMEDIFF(ch.call_end_time, ch.call_start_time)" => "call_duration",
            "TIMEDIFF(ch.session_end_time, ch.session_start_time)" => "session_duration",
            "TIMEDIFF(TIMEDIFF(ch.session_end_time, ch.session_start_time), TIMEDIFF(ch.call_end_time, ch.call_start_time))" => "listens_beeps",
            "ch.created_at" => "created_at",
        ];

        $whereCollection = [];
        $whereCollection[] = "ch.organization_id = $organization_id";
        $whereCollection[] = "ch.status_id IS NOT NULL";

        if ($message->getParameter("period") instanceof DatePeriod) {
            /** @var \DatePeriod $period */
            $period = $message->getParameter("period");

            $start = $period->getStartDate();
            $start->setTimezone($this->timezone);

            $end = $period->getEndDate();
            $end->setTimezone($this->timezone);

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
            $start->setTimezone($this->timezone);

            $end = $contactCreatedAt->getEndDate();
            $end->setTimezone($this->timezone);

            $whereCollection[] = sprintf("c.created_at BETWEEN '%s' AND '%s'",
                $start->format("Y-m-d H:i:s"),
                $end->format("Y-m-d H:i:s")
            );
        }

        // Сортировка
        if ($message->hasParameter("order_by")) {
            switch ($message->getParameter("order_by")) {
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
                    $orderBy = "ch.created_at";
                    break;
            }
        } else {
            $orderBy = "ch.created_at";
        }
        $orderBy .= $message->getParameter("order_direction") ? " " . $message->getParameter("order_direction") : " ASC";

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
                LEFT JOIN contacts c ON c.id = ch.contact_id
                LEFT JOIN contacts_to_tags ctt ON ctt.contact_id = ch.contact_id
                LEFT JOIN statuses s ON s.id = ch.status_id
                LEFT JOIN statuses_groups sg ON sg.id = s.group_id
            WHERE $where 
            ORDER BY $orderBy
        ";

        return $this->entityManager
            ->getConnection()
            ->executeQuery($sql)
            ->iterateAssociative();
    }
}
