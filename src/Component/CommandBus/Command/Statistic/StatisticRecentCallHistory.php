<?php

namespace Src\Component\CommandBus\Command\Statistic;

use DatePeriod;
use Doctrine\ORM\Query\ResultSetMapping;
use Src\Classes\Helper;
use Src\Classes\NativePaginator;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\InputInterface;
use Src\DTO\StatisticContactHistoryDTO;

/**
 *
 */
class StatisticRecentCallHistory extends AbstractCommand implements CommandBusHandleInterface, CommandBusBeforeHandle
{
    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return mixed|void
     * @throws \Exception
     */
    public function beforeHandle(InputInterface $input)
    {
        if ($input->hasParameter("period")) {
            $input->setParameter("period", Helper::unixtimeToDatePeriod($input->getParameter("period")));
        }

        if ($input->hasParameter("contact_created_at")) {
            $input->setParameter("contact_created_at", Helper::unixtimeToDatePeriod($input->getParameter("contact_created_at")));
        }
    }


    /**
     * @return mixed
     */
    public function handle(InputInterface $input)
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

            $whereCollection[] = sprintf("ch.created_at BETWEEN '%s' AND '%s'",
                $period-> getStartDate()->format("Y-m-d H:i:s"),
                $period->getEndDate()->format("Y-m-d H:i:s")
            );
        }

        // Проект
        if ($input->hasParameter("project_id")) {
            $whereCollection[] = sprintf("ch.project_id = %d", $input->getParameter('project_id'));
        }

        // Владелец
        if ($input->hasParameter('owner_id')) {
            $whereCollection[] = sprintf("ch.owner_id = %d", $input->getParameter('owner_id'));
        }

        // Статусы
        if ($input->hasParameter('status_ids')) {
            $whereCollection[] = sprintf( "ch.status_id IN (%s)", join(",", $input->getParameter("status_ids")));
        }

        // Сортировка по дате создания записи
        $orderByCollection[] = "ch.created_at DESC";

        $where = join(" AND ", $whereCollection);
        $orderBy = join(", ", $orderByCollection);

        $sr = [];
        foreach ($fields as $l => $r) {
            $sr[] = sprintf("%s AS `%s`", $l, $r);
        }
        $select = join(", ", $sr);
        $sql = "
            SELECT $select FROM (SELECT MAX(ch_sq.id) AS ch_id FROM contacts_history ch_sq WHERE (ch_sq.organization_id = 1) GROUP BY ch_sq.contact_id) maxch 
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

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $paginator->count(),
            ],
            "data" => $this->normalizer->normalize($paginator->getQuery()->getResult())
        ]);
    }
}