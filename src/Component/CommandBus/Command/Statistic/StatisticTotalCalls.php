<?php

namespace Src\Component\CommandBus\Command\Statistic;

use DatePeriod;
use Src\Classes\Helper;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Validator\Constraints\Unixtime;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Общее количество совершенных звонков.
 * ============================================
 */
class StatisticTotalCalls extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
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
     * @throws \Doctrine\ORM\NoResultException
     * @throws \Doctrine\ORM\NonUniqueResultException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $qb = $this->getEntityManager()
            ->createQueryBuilder()
            ->from(Entity\ContactHistory::class, "ch");

        $qb = $qb->leftJoin("ch.contact", "contact");

        if ($input->getParameter("contact_created_at") instanceof DatePeriod) {
            /** @var \DatePeriod $contactCreatedAt */
            $contactCreatedAt = $input->getParameter("contact_created_at");
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("contact.created_at", ":contact_start_created_at", ":contact_end_created_at")
                );

            $qb = $qb->setParameter("contact_start_created_at", $contactCreatedAt->getStartDate());
            $qb = $qb->setParameter("contact_end_created_at", $contactCreatedAt->getEndDate());
        }

        // За заданный период
        if ($input->getParameter("period") instanceof DatePeriod) {
            /** @var \DatePeriod $period */
            $period = $input->getParameter("period");

            $qb = $qb->andWhere($qb
                ->expr()
                ->between("ch.created_at", ":start_created_at", ":end_created_at"));

            $qb = $qb->setParameter("start_created_at", $period->getStartDate());
            $qb = $qb->setParameter("end_created_at", $period->getEndDate());
        }

        // По создателю.
        if ($input->hasParameter("creator_id")) {
            $qb = $qb->andWhere("ch.creator = :creator_id");
            $qb = $qb->setParameter("creator_id", $input->getParameter("creator_id"));
        }

        // По владельцу.
        if ($input->hasParameter("owner_id")) {
            $qb = $qb->andWhere("ch.owner = :owner_id");
            $qb = $qb->setParameter("owner_id", $input->getParameter("owner_id"));
        }

        // По группам
        if ($input->hasParameter("group_ids")) {
            $qb = $qb->andWhere(
                $qb->expr->in("ch.user_group", ":group_ids")
            )->setParameter("group_ids", $input->getParameter("group_ids"));
        }

        // Теги
        if ($input->hasParameter("tag_ids")) {
            $qb = $qb
                ->andWhere($this->getEntityManager()
                    ->getExpressionBuilder()
                    ->in("ch.contact", $this->getEntityManager()
                        ->createQueryBuilder()
                        ->from(Entity\ContactTag::class, "ct")
                        ->leftJoin("ct.contact", "ct_contact")
                        ->distinct()
                        ->select("ct_contact.id")
                        ->andWhere($qb
                            ->expr()
                            ->in("ct.id", ":tag_ids")
                        )->getDQL()))
                ->setParameter("tag_ids", $input->getParameter("tag_ids"));
        }

        // По статусам
        if ($input->hasParameter("status_ids")) {
            $qb = $qb->andWhere($qb->expr()->in("ch.status", ":status_ids"));
            $qb = $qb->setParameter("status_ids", $input->getParameter("status_ids"));
        }

        // По проектам
        if ($input->hasParameter("project_id")) {
            $qb = $qb->andWhere("ch.project = :project_id");
            $qb = $qb->setParameter("project_id", $input->getParameter("project_id"));
        }

        $output->write((int)$qb
            ->select($qb->expr()->countDistinct("ch.id"))
            ->getQuery()
            ->getSingleScalarResult());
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