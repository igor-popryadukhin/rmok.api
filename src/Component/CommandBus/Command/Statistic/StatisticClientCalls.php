<?php

namespace App\Component\CommandBus\Command\Statistic;

use DatePeriod;
use App\Classes\Helper;
use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Validator\Constraints\Unixtime;
use Symfony\Component\Validator\Constraints as Assert;
use function Doctrine\ORM\QueryBuilder;

/**
 *
 */
class StatisticClientCalls extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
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
            $input->setParameter("period", Helper::unixtimeToDatePeriod($input->getParameter("period")));
        }
        if ($input->hasParameter("contact_created_at")) {
            $input->setParameter("contact_created_at", Helper::unixtimeToDatePeriod($input->getParameter("contact_created_at")));
        }

      $input->setParameter("owner_id", $this->getUser()->getId());
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return mixed
     * @throws \Doctrine\ORM\NoResultException
     * @throws \Doctrine\ORM\NonUniqueResultException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $whereCollection = [];
        $whereCollection[] = sprintf("ch.organization_id = %d", $this->getUser()->getOrganization()->getId());
        $whereCollection[] = "ch.status_id IS NOT NULL";

        if ($input->getParameter("period") instanceof DatePeriod) {
            /** @var \DatePeriod $period */
            $period = $input->getParameter("period");

            $whereCollection[] = sprintf("ch.created_at BETWEEN '%s' AND '%s'",
                $period-> getStartDate()->format("Y-m-d H:i:s"),
                $period->getEndDate()->format("Y-m-d H:i:s")
            );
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

        $sql = "SELECT 
                    COUNT(*) 
                FROM (SELECT ch.contact_id
                    FROM contacts_history ch 
                    LEFT JOIN contacts_to_tags ctt ON ctt.contact_id = ch.contact_id
                    WHERE $where
                    GROUP BY ch.contact_id) client_count";

        return (int)$this
            ->getEntityManager()
            ->getConnection()
            ->fetchOne($sql);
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