<?php

namespace Src\Repository;

use DatePeriod;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use InvalidArgumentException;
use Src\DBAL\TaskStateType;
use Src\Entity\Task;

/**
 * @method Task|null find($id, $lockMode = null, $lockVersion = null)
 * @method Task|null findOneBy(array $criteria, array $orderBy = null)
 * @method Task[]    findAll()
 * @method Task[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TaskRepository extends ServiceEntityRepository
{

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Task::class);
    }

    /**
     * @param array $params
     *
     * @return Paginator
     */
    public function findTasks(array $params = []): Paginator
    {
        $planned_for = $params["planned_for"] ?? null;
        $owner_id = (integer)($params["owner_id"] ?? 0);
        $contact_id = (integer)($params["contact_id"] ?? 0);
        $project_id = (integer)($params["project_id"] ?? 0);
        $status_id = (integer)($params["status_id"] ?? 0);
        $state = $params["state"] ?? "";
        $q = $params["q"] ?? "";
        $offset = (integer)$params["offset"] ?? 0;
        $count = (integer)$params["count"] ?? 50;
        $sorting = (array)($params["sorting"] ?? []);

        $available_states = array_merge(["all"], TaskStateType::toArray()); // Доступные варианты

        if (!in_array($state, $available_states)) {
            throw new InvalidArgumentException(sprintf("Invalid argument \"%s\", available values [%s]", $available_states, implode(", ", $available_states)));
        }

        $qb = $this->createQueryBuilder("t");
        // Ручной Mapping на DTO ради экономии.
        $qb = $qb->select("NEW Src\DTO\TaskItemDTO(
            t.id,
            t.state,
            t.description,
            t.created_at,
            t.planned_for,
            t.type,
            contact.id,
            contact.first_name,
            contact.last_name,
            contact.middle_name,
            last_status.id,
            last_status.name,
            last_status_group.color,
            owner.id,
            owner.first_name,
            owner.last_name,
            owner.middle_name,
            author.id,
            author.first_name,
            author.last_name,
            author.middle_name
        )");
        $qb = $qb->leftJoin("t.contact", "contact");
        $qb = $qb->leftJoin("t.owner", "owner");
        $qb = $qb->leftJoin("t.author", "author");
        $qb = $qb->leftJoin("contact.last_status", "last_status");
        $qb = $qb->leftJoin("last_status.group", "last_status_group");

        if ($planned_for instanceof DatePeriod) {
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("t.planned_for", ":planned_for_start", ":planned_for_end")
                )->setParameter("planned_for_start", $planned_for->getStartDate())
                ->setParameter("planned_for_end", $planned_for->getEndDate());
        }

        if ($owner_id > 0) {
            $qb = $qb->andWhere("t.owner = :owner_id")->setParameter("owner_id", $owner_id);
        }

        if ($contact_id > 0) {
            $qb = $qb->andWhere("t.contact = :contact_id")->setParameter("contact_id", $contact_id);
        }

        if ($project_id > 0) {
            $qb = $qb->andWhere("t.project = :project_id")->setParameter("project_id", $project_id);
        }

        if ($state == "done") {
            $qb = $qb->andWhere("t.state = :state")
                ->setParameter("state", TaskStateType::convert($state));
        } else if ($state == "pending") {
            $qb = $qb->andWhere("t.state = :state")
                ->setParameter("state", TaskStateType::convert($state));
        }

        if (!empty($q)) {
            $qb = $qb->andWhere("t.description LIKE :description")
                ->setParameter("status_id", "%$status_id%");
        }

        if ($status_id > 0) {
            $qb = $qb->andWhere("contact.last_status = :status_id")->setParameter("status_id", $status_id);
        }

        foreach ($sorting as $field => $order) {
            $qb = $qb->addOrderBy("t.$field", strtoupper($order));
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        $paginator = new Paginator($qb->getQuery());
        $paginator->setUseOutputWalkers(false);
        return $paginator;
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

        $qb = $this->createQueryBuilder("t");
        $qb = $qb->select($qb->expr()->countDistinct("t"));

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
