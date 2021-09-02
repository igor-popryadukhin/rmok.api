<?php

namespace Src\Component\CommandBus\Command\Statistic;

use DatePeriod;
use DateTimeZone;
use Src\Classes\Helper;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Validator\Constraints\Unixtime;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Статистические данные по последним звонкам.
 * ============================================
 * Данные для круговой диаграммы.
 *
 * Результат работы - ассоциативный массив.
 * --------------------------------------------
 * labels - Значения текстовых наименований.
 * series - Значения для построения графика.
 * colors - Значения цветов.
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
     * @param \Src\Component\CommandBus\Input\InputInterface   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \Doctrine\DBAL\Exception
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        // Текущая организация
        $organization_id = $this->getUser()->getOrganization()->getId();

        $fields = [
            "s.id" => "status_id",
            "s.name" => "status_name",
            "sg.color" => "status_color",
            "p.name" => "project_name",
            "COUNT(s.id)" => "total"
        ];

        $whereCollection = [];
        // ====================================================================================
        $whereCollection[] = sprintf("ch.organization_id = '%d'", $organization_id);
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

        // Владелец (пользователь, лицо которые имеет отношение к данным записям)
        if ($input->hasParameter("owner_id")) {
            $whereCollection[] = sprintf("ch.owner_id = %d", $input->getParameter('owner_id'));
        }

        // Группа пользователя. (В прошедшем времени)
        // * В прошедшем времени - это когда в историю записали ID группы, а пользователь был перемещён в другую.
        if ($input->hasParameter("user_group_id")) {
            $whereCollection[] = sprintf("ch.user_group_id = %d", $input->getParameter('user_group_id'));
        }


        // Статусы
        if ($input->hasParameter("status_ids")) {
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

            $whereCollection[] = sprintf("с.created_at BETWEEN '%s' AND '%s'",
                $start->format("Y-m-d H:i:s"),
                $end->format("Y-m-d H:i:s")
            );
        }

        $where = join(" AND ", $whereCollection);

        $sr = [];
        foreach ($fields as $l => $r) {
            $sr[] = sprintf("%s AS `%s`", $l, $r);
        }
        $select = join(", ", $sr);

        $sql = "SELECT $select 
                FROM (SELECT MAX(ch_sq.id) AS ch_id FROM contacts_history ch_sq WHERE (ch_sq.organization_id = $organization_id $only_project) GROUP BY ch_sq.contact_id) maxch
                JOIN contacts_history ch ON maxch.ch_id = ch.id 
                LEFT JOIN contacts с ON с.id = ch.contact_id
                LEFT JOIN contacts_to_tags ctt ON ctt.contact_id = ch.contact_id
                LEFT JOIN statuses s ON s.id = ch.status_id AND s.organization_id = $organization_id
                LEFT JOIN statuses_groups sg ON sg.id = s.group_id AND sg.organization_id = $organization_id
                LEFT JOIN projects p ON p.id = ch.project_id AND p.organization_id = $organization_id
                WHERE $where 
                GROUP BY s.id, s.name, sg.color, p.name";

        $pie = $this
            ->getEntityManager()
            ->getConnection()
            ->fetchAllAssociative($sql);

        $pieLabels = [];
        $pieSeries = [];
        $pieColors = [];

        foreach ($pie as $item) {
            $pieLabels[] = sprintf("%s - %d (%s)", $item["status_name"], $item["total"], $item["project_name"]);
            $pieSeries[] = (integer)$item["total"];
            $pieColors[] = $item["status_color"];
        }

        $output->write([
            "labels" => $pieLabels,
            "series" => $pieSeries,
            "colors" => $pieColors
        ]);
    }


    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @throws \Src\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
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

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}