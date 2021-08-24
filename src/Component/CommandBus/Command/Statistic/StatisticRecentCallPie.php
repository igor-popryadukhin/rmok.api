<?php

namespace Src\Component\CommandBus\Command\Statistic;

use DatePeriod;
use Src\Classes\Helper;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Validator\Constraints\Unixtime;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 */
class StatisticRecentCallPie extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
{

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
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
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return mixed
     * @throws \Doctrine\DBAL\Exception
     */
    public function handle(InputInterface $input)
    {
        $fields = [
            "s.id" => "status_id",
            "s.name" => "status_name",
            "sg.color" => "status_color",
            "p.name" => "project_name",
            "COUNT(s.id)" => "total"
        ];

        $whereCollection = [];
        $whereCollection[] = sprintf("ch.organization_id = '%d'", $this->getUser()->getOrganization()->getId());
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
        if ($input->hasParameter("owner_id")) {
            $whereCollection[] = sprintf("ch.owner_id = %d", $input->getParameter('owner_id'));
        }

        // Статусы
        if ($input->hasParameter("status_ids")) {
            $whereCollection[] = sprintf( "status_id IN (%s)", join(",", $input->getParameter("status_ids")));
        }

        $where = join(" AND ", $whereCollection);

        $sr = [];
        foreach ($fields as $l => $r) {
            $sr[] = sprintf("%s AS `%s`", $l, $r);
        }
        $select = join(", ", $sr);

        $sql = "SELECT $select 
                FROM (SELECT MAX(ch_sq.id) AS ch_id FROM contacts_history ch_sq WHERE (ch_sq.organization_id = 1) GROUP BY ch_sq.contact_id) maxch
                JOIN contacts_history ch ON maxch.ch_id = ch.id 
                LEFT JOIN contacts_to_tags ctt ON ctt.contact_id = ch.contact_id
                LEFT JOIN statuses s ON s.id = ch.status_id
                LEFT JOIN statuses_groups sg ON sg.id = s.group_id
                LEFT JOIN projects p ON p.id = ch.project_id
                WHERE $where 
                GROUP BY s.id, s.name, sg.color, p.name";

        // В рамках временного интервала
        if ($input->getParameter("period") instanceof DatePeriod) {
            // PERIOD
        }

        if ($input->getParameter("contact_created_at") instanceof DatePeriod) {
           // CONTACT CREATED AT
        }

        if ($input->hasParameter("status_ids")) {
            // STATUS
        }

        // Группы
        if ($input->hasParameter("user_group_id")) {
            // GROUP
        }

        // Теги
        if ($input->hasParameter("tag_ids")) {
            // TAGS
        }

        // Проект
        if ($input->hasParameter("project_id")) {
            // PROJECT
        }

        return $this
            ->getEntityManager()
            ->getConnection()
            ->fetchAllAssociative($sql);
    }


    public function validate(InputInterface $input)
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "period" => [
                            new Assert\Optional([])
                        ],
                        "owner_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "user_group_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "status_ids" => [
                            new Assert\Optional([
                                new Assert\Type("array")
                            ])
                        ],
                        "project_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "tag_ids" => [
                            new Assert\Optional([
                                new Assert\Type("array")
                            ])
                        ],
                        "contact_created_at" => [
                            new Assert\Optional([
                                new Unixtime()
                            ])
                        ]
                    ]
                ])
            );
    }
}