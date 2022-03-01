<?php

namespace App\Component\CommandBus\Command\Statistic;

use App\Classes\Helper;
use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use DatePeriod;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Общее количество совершенных звонков.
 * ============================================
 */
class StatisticTotalCalls extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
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
            $period = explode("|", $input->getParameter("period"));

            $date1 = \DateTime::createFromFormat("Y-m-d", $period[0]);
            $date2 = \DateTime::createFromFormat("Y-m-d", $period[1]);

            $date1->setTime(0, 0, 0);
            $date2->setTime(23, 59, 59);

            $input->setParameter(
                "period",
                new \DatePeriod(
                    $date1,
                    new \DateInterval("P1D"),
                    $date2
                )
            );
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

        // По владельцу.
        if ($input->hasParameter("owner_id")) {
            $qb = $qb->andWhere("ch.owner = :owner_id");
            $qb = $qb->setParameter("owner_id", $input->getParameter("owner_id"));
        }

        // По группам
        if ($input->hasParameter("user_group_id")) {
            $qb = $qb->andWhere("ch.user_group = :user_group_id")
                ->setParameter("user_group_id", $input->getParameter("user_group_id"));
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

        $output->write([
            "count" => (int)$qb
                ->select($qb->expr()->countDistinct("ch.id"))
                ->getQuery()
                ->getSingleScalarResult()
        ]);
    }


    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return mixed|void
     * @throws \App\Exception\Http\BadRequestException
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
                            new Assert\Optional([])
                        ]
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}