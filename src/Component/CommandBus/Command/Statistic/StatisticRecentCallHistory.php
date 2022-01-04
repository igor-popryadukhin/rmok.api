<?php

namespace App\Component\CommandBus\Command\Statistic;

use DatePeriod;
use DateTimeZone;
use Doctrine\ORM\Query\ResultSetMapping;
use App\Classes\Helper;
use App\Classes\NativePaginator;
use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\DTO\StatisticContactHistoryDTO;

/**
 * Статистические данные по последним звонкам.
 * ============================================
 * Исторические данные последних совершённых звонков.
 *
 */
class StatisticRecentCallHistory extends AbstractCommand implements CommandBusHandleInterface, CommandBusBeforeHandle
{
    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \Exception
     */
    public function beforeHandle(InputInterface $input)
    {
        if ($input->hasParameter("period")) {
            $input->setParameter("period", Helper::strPeriodToDatePeriod($input->getParameter("period")));
        }

        if ($input->hasParameter("contact_created_at")) {
            $input->setParameter("contact_created_at", Helper::unixtimeToDatePeriod($input->getParameter("contact_created_at")));
        }
    }


    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \Doctrine\DBAL\Exception
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $offset = (int)$input->getParameter("offset", 0);
        $count = (int)$input->getParameter("count", 50);

        $fields = [
            "`ch`.`id`" => "id",
            "`c`.`id`" => "contact_id",
            "`c`.`first_name`" => "contact_first_name",
            "`c`.`last_name`" => "contact_last_name",
            "`c`.`middle_name`" => "contact_middle_name",
            "`u`.`id`" => "user_id",
            "`u`.`first_name`" => "user_first_name",
            "`u`.`last_name`" => "user_last_name",
            "`u`.`middle_name`" => "user_middle_name",
            "`s`.`id`" => "status_id",
            "`s`.`name`" => "status_name",
//            "`p`.`id`" => "project_id",
//            "`p`.`name`" => "project_name",
            "`sg`.`color`" => "status_color",
            "`ch`.`comment`" => "comment",
            "`ch`.`audio_recording_id`" => "audio_recording_id",
            "TIMEDIFF(`ch`.`call_end_time`, `ch`.`call_start_time`)" => "call_duration",
            "TIMEDIFF(`ch`.`session_end_time`, `ch`.`session_start_time`)" => "session_duration",
            "TIMEDIFF(TIMEDIFF(`ch`.`session_end_time`, `ch`.`session_start_time`), TIMEDIFF(`ch`.`call_end_time`, `ch`.`call_start_time`))" => "listens_beeps",
            "`ch`.`created_at`" => "created_at",
        ];

        $orderByCollection = [];
        $whereCollection = [];
        $whereCollection[] = "ch.status_id IS NOT NULL";

        if ($input->getParameter("period") instanceof DatePeriod) {
            /** @var \DatePeriod $period */
            $period = $input->getParameter("period");

            $start = $period->getStartDate();
            $start->setTimezone(new DateTimeZone("UTC"));

            $end = $period->getEndDate();
            $end->setTimezone(new DateTimeZone("UTC"));

            $whereCollection[] = sprintf("ch.created_at BETWEEN '%s' AND '%s'",
                $start->format("Y-m-d H:i:s"),
                $end->format("Y-m-d H:i:s")
            );
        }

        $only_project = ""; // Последний статус контакта в проекте
        // Проект
        if ($input->hasParameter("project_id")) {
            // $whereCollection[] = sprintf("ch.project_id = %d", $input->getParameter('project_id'));
            $only_project = sprintf("AND ch_sq.project_id = %d", $input->getParameter('project_id'));
        }

        // Владелец
        if ($input->hasParameter('owner_id')) {
            $whereCollection[] = sprintf("ch.owner_id = %d", $input->getParameter('owner_id'));
        }

        // Группа пользователя. (В прошедшем времени)
        // * В прошедшем времени - это когда в историю записали ID группы, а пользователь был перемещён в другую.
        if ($input->hasParameter("user_group_id")) {
            $whereCollection[] = sprintf("ch.user_group_id = %d", $input->getParameter('user_group_id'));
        }

        // Статусы
        if ($input->hasParameter('status_ids')) {
            $whereCollection[] = sprintf( "ch.status_id IN (%s)", join(",", $input->getParameter("status_ids")));
        }

        // Теги
        if ($input->hasParameter("tag_ids")) {
            $whereCollection[] = sprintf( "ctt.tag_id IN (%s)", join(",", $input->getParameter("tag_ids")));
        }

        // Дата создания контакта
        if ($input->getParameter("contact_created_at") instanceof DatePeriod) {
            /** @var \DatePeriod $contactCreatedAt */
            $contactCreatedAt = $input->getParameter("contact_created_at");

            $start = $contactCreatedAt->getStartDate();
            $start->setTimezone(new DateTimeZone("UTC"));

            $end = $contactCreatedAt->getEndDate();
            $end->setTimezone(new DateTimeZone("UTC"));

            $whereCollection[] = sprintf("c.created_at BETWEEN '%s' AND '%s'",
                $start->format("Y-m-d H:i:s"),
                $end->format("Y-m-d H:i:s")
            );
        }

        // Сортировка
        if ($input->hasParameter("order_by")) {
            switch ($input->getParameter("order_by")) {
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
        $orderBy .= $input->getParameter("order_direction") ? " " . $input->getParameter("order_direction") : " ASC";

        $where = join(" AND ", $whereCollection);

        $sr = [];
        foreach ($fields as $l => $r) {
            $sr[] = sprintf("%s AS `%s`", $l, $r);
        }
        $select = join(", ", $sr);

        $sql = "
            SELECT $select, 
                   CONCAT(c.first_name,  ' ', c.last_name, ' ', c.middle_name) as `contact_full_name`, 
                   CONCAT(u.first_name,  ' ', u.last_name, ' ', u.middle_name) as `manager_full_name`
            FROM (SELECT MAX(ch_sq.id) AS ch_id FROM contacts_history ch_sq WHERE (ch_sq.organization_id = 1 $only_project) GROUP BY ch_sq.contact_id) maxch 
                JOIN contacts_history ch ON maxch.ch_id = ch.id 
                LEFT JOIN users u ON u.id = ch.creator_id
                LEFT JOIN contacts c ON c.id = ch.contact_id
                LEFT JOIN contacts_to_tags ctt ON ctt.contact_id = ch.contact_id
                LEFT JOIN statuses s ON s.id = ch.status_id
                LEFT JOIN statuses_groups sg ON sg.id = s.group_id
            WHERE $where 
            ORDER BY $orderBy 
            LIMIT $count OFFSET $offset
        ";

        $rsm = new ResultSetMapping();

        $index = 0;
        foreach ($fields as $field => $value) {
            $rsm->newObjectMappings[$value] = [
                "fieldName" => $value,
                "argIndex" => $index++,
                "className" => StatisticContactHistoryDTO::class,
                "objIndex" => 0
            ];
            $rsm->scalarMappings[$value] = $value;

            $rsm->typeMappings[$value] = "string";

        }

        $nq = $this->getEntityManager()
            ->createNativeQuery($sql, $rsm);

        $paginator = new NativePaginator($nq);

        $output->write([
            "meta" => [
                "count" => $paginator->count(true, 120),
            ],
            "data" => array_map(fn($e) => $this->normalize($e), $paginator->getQuery()->getResult() ?? [])
        ]);
    }

    /**
     * @param \App\DTO\StatisticContactHistoryDTO $object
     *
     * @return array
     * @throws \Exception
     */
    private function normalize (StatisticContactHistoryDTO $object)
    {
        $normalized = [
            "id" => $object->getId(),
            "owner" => [
                "id" => $object->getOwnerId(),
                "first_name" => $object->getOwnerFirstName(),
                "last_name" => $object->getOwnerLastName(),
                "middle_name" => $object->getOwnerMiddleName(),
                "full_name" => trim(join(" ", [
                    $object->getOwnerLastName(),
                    $object->getOwnerFirstName(),
                    $object->getOwnerMiddleName()
                ])),
            ],
            "call_duration" => $object->getCallDuration(),
            "session_duration" => $object->getSessionDuration(),
            "listens_beeps" => $object->getListensBeeps(),
            "audio_recording_id" => $object->getAudioRecordingId(),
            "comment" => $object->getComment()
        ];

        $normalized["status"] = null;
        if ($object->getStatusId() > 0) {
            $normalized["status"] = [
                "id" => $object->getStatusId(),
                "name" => $object->getStatusName(),
                "color" => $object->getStatusColor()
            ];
        }

        $normalized["created_at"] = $object->getCreatedAt();

        $normalized["contact"] = null;
        if ($object->getContactId() > 0) {
            $normalized["contact"] = [
                "id" => $object->getContactId(),
                "first_name" => $object->getContactFirstName(),
                "last_name" => $object->getContactLastName(),
                "middle_name" => $object->getContactMiddleName(),
                "full_name" => trim(join(" ", [
                    $object->getContactLastName(),
                    $object->getContactFirstName(),
                    $object->getContactMiddleName()
                ])),
            ];

            if (empty($normalized["contact"]["full_name"])) {
                $normalized["contact"]["full_name"] = "Без имени";
            }
        }

        return $normalized;
    }
}