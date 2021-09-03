<?php

namespace Src\MessageHandler;

use DatePeriod;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Src\Classes\Helper;
use Src\DBAL\TaskStateType;
use Src\Entity as Entity;
use Src\Message\CalculateTaskPendingCount;
use Src\Message\SSENotification;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * CalculateTaskPendingCountHandler
 */
final class CalculateTaskPendingCountHandler implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;
    private MessageBusInterface $messageBus;

    /**
     * @param EntityManagerInterface                           $entityManager
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        MessageBusInterface    $messageBus
    )
    {
        $this->entityManager = $entityManager;
        $this->messageBus = $messageBus;
    }

    /**
     * @throws \Exception
     */
    public function __invoke(CalculateTaskPendingCount $message)
    {
        $this->entityManager->getConfiguration()->setSQLLogger(null);

        $responseArray = new ArrayCollection();
        foreach ($message->getParams() as $parameter) {

            if (isset($parameter["params"]["planned_for"])) {
                $parameter["params"]["planned_for"] = Helper::unixtimeToDatePeriod($parameter['params']["planned_for"]);
            }

            $count = $this->calcCount([
                "project_id" => $parameter["params"]["project_id"] ?? 0, // Для кого?
                "owner_id" => $message->getUserId(), // Для кого?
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

        if ($message->getUserId()) {
            $this->messageBus
                ->dispatch(
                    new SSENotification(
                        "result-count-open-tasks",
                        $responseArray->toArray(),
                        $message->getUserId()
                    ));
        }
    }



    /**
     * @param array $params
     *
     * @return int
     */
    public function calcCount(array $params): int
    {
        $owner_id = (int)($params["owner_id"] ?? 0);
        $planned_for = $params["planned_for"] ?? null;
        $contact_id = (int)($params["contact_id"] ?? 0);
        $project_id = (int)($params["project_id"] ?? 0);
        $status_id = (int)($params["status_id"] ?? 0);
        $state = (string)($params["state"] ?? "");

        $qb = $this->entityManager->createQueryBuilder();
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

        if ($planned_for instanceof DatePeriod) {
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("t.planned_for", ":planned_for_start", ":planned_for_end")
                )->setParameter("planned_for_start", $planned_for->getStartDate())
                ->setParameter("planned_for_end", $planned_for->getEndDate());
        }

        if ($state == "done") {
            $qb = $qb->andWhere("t.state = :state")
                ->setParameter("state", TaskStateType::convert($state));
        } else if ($state == "pending") {
            $qb = $qb->andWhere("t.state = :state")
                ->setParameter("state", TaskStateType::convert($state));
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