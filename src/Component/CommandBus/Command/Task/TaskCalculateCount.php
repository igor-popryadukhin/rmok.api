<?php

namespace App\Component\CommandBus\Command\Task;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\DBAL\TaskStateType;
use App\Entity as Entity;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class TaskCalculateCount
    extends AbstractCommand
    implements CommandBusHandleInterface
{

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Exception
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $responseArray = new ArrayCollection();
        foreach ($input->getParameters() as $parameter) {
            if (isset($parameter["params"]["planned_for"])) {
                $values = explode("|", $parameter["params"]["planned_for"]);

                $start = \DateTime::createFromFormat("Y-m-d", $values[0])
                    ->setTime(0, 0, 0);
                $end = \DateTime::createFromFormat("Y-m-d", $values[1])
                    ->setTime(23, 59, 59);

                $parameter["params"]["planned_for"] =  new \DatePeriod($start, new \DateInterval("P1D"), $end);
            }

            $count = $this->calcCount([
                "project_id" => $parameter["params"]["project_id"] ?? 0,
                "owner_id" => $parameter["params"]["owner_id"] ?? 0,
                "planned_for" => $parameter["params"]["planned_for"] ?? null,
                "status_id" => $parameter["params"]["status_id"] ?? 0,
                "state" => "pending"
            ]);

            $responseArray->add([
                "id" =>  $parameter["id"],
                "count" =>  $count
            ]);

            unset($param);
        }

        $output->write($responseArray->toArray());
    }


    /**
     * @param array $params
     *
     * @return int
     */
    private function calcCount(array $params): int
    {
        $owner_id = (int)($params["owner_id"] ?? 0);
        $planned_for = $params["planned_for"] ?? null;
        $contact_id = (int)($params["contact_id"] ?? 0);
        $project_id = (int)($params["project_id"] ?? 0);
        $status_id = (int)($params["status_id"] ?? 0);
        $state = (string)($params["state"] ?? "");

        $qb = $this->getEntityManager()->createQueryBuilder();
        $qb = $qb->select($qb->expr()->countDistinct("t"))
            ->from(Entity\Task::class, "t");

        if ($owner_id > 0) {
            $qb = $qb->andWhere("t.owner = :owner_id")->setParameter("owner_id", $owner_id);
        }

        if ($contact_id > 0) {
            $qb = $qb->andWhere("t.contact = :contact_id")->setParameter("contact_id", $contact_id);
        }

        if ($project_id > 0) {
            $qb = $qb->andWhere("t.project = :project_id")->setParameter("project_id", $project_id);
        }

        if ($planned_for instanceof \DatePeriod) {
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("t.planned_for", ":planned_for_start", ":planned_for_end")
                )->setParameter("planned_for_start", $planned_for->getStartDate())
                ->setParameter("planned_for_end", $planned_for->getEndDate());
        }

        if ($state == "done") {
            $qb = $qb->andWhere("t.state = :state")
                ->setParameter("state", TaskStateType::convertToDBValue($state));
        } else if ($state == "pending") {
            $qb = $qb->andWhere("t.state = :state")
                ->setParameter("state", TaskStateType::convertToDBValue($state));
        }

        if ($status_id > 0) {
            $qb = $qb->leftJoin("t.contact", "contact");
            $qb = $qb->leftJoin("contact.last_status", "last_status");
            $qb = $qb->andWhere("last_status.id = :status_id")
                ->setParameter("status_id", $status_id);
        }

        try {
            return (integer)$qb->getQuery()->getSingleScalarResult();
        } catch (NoResultException | NonUniqueResultException $e) {
            return 0;
        }
    }
}