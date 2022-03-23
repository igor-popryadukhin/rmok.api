<?php

namespace App\Repository;

use App\DBAL\TaskStateType;
use App\Entity\Task;
use DatePeriod;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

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
     * @param string|null      $q
     * @param \DatePeriod|null $planned_for
     * @param int              $owner_id
     * @param int              $contact_id
     * @param int              $project_id
     * @param int              $status_id
     * @param int              $state
     * @param int              $offset
     * @param int              $count
     * @param array            $sorting
     *
     * @return Paginator
     */
    public function findTasks(
        string $q = null,
        DatePeriod|null $planned_for = null,
        int $owner_id = 0,
        int $contact_id = 0,
        int $project_id = 0,
        int $status_id = 0,
        string|null $state = null,
        int $offset = 0,
        int $count = 100,
        array $sorting = [],
    ): Paginator
    {
        $qb = $this->createQueryBuilder("t");
        // Ручной Mapping на DTO ради экономии.
        $qb = $qb->select("t.id as id");
        $qb = $qb->addSelect("t.state as state");
        $qb = $qb->addSelect("t.description as description");
        $qb = $qb->addSelect("t.created_at as created_at");
        $qb = $qb->addSelect("t.planned_for as planned_for");
        $qb = $qb->addSelect("t.type as type");
        $qb = $qb->addSelect("contact.id as contact_id");
        $qb = $qb->addSelect("contact.first_name as contact_first_name");
        $qb = $qb->addSelect("contact.last_name as contact_last_name");
        $qb = $qb->addSelect("contact.middle_name as contact_middle_name");
        $qb = $qb->addSelect("last_status.id as contact_last_status_id");
        $qb = $qb->addSelect("last_status.name as contact_last_status_name");
        $qb = $qb->addSelect("last_status_group.color as contact_last_status_color");
        $qb = $qb->addSelect("owner.id as owner_id");
        $qb = $qb->addSelect("owner.first_name as owner_first_name");
        $qb = $qb->addSelect("owner.last_name as owner_last_name");
        $qb = $qb->addSelect("owner.middle_name as owner_middle_name");
        $qb = $qb->addSelect("author.id as author_id");
        $qb = $qb->addSelect("author.first_name as author_first_name");
        $qb = $qb->addSelect("author.last_name as author_last_name");
        $qb = $qb->addSelect("author.middle_name as author_middle_name");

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
            $qb = $qb->andWhere("t.owner = :owner_id")
                ->setParameter("owner_id", $owner_id);
        }

        if ($contact_id > 0) {
            $qb = $qb->andWhere("t.contact = :contact_id")
                ->setParameter("contact_id", $contact_id);
        }

        if ($project_id > 0) {
            $qb = $qb->andWhere("t.project = :project_id")
                ->setParameter("project_id", $project_id);
        }

        if (!empty($state)) {
            $qb = $qb->andWhere("t.state = :state")
                ->setParameter("state", TaskStateType::convertToDBValue($state));
        }

        if (!empty($q)) {
            $qb = $qb->andWhere("t.description LIKE :description")
                ->setParameter("description", "%$q%");
        }

        if ($status_id > 0) {
            $qb = $qb->andWhere("contact.last_status = :status_id")
                ->setParameter("status_id", $status_id);
        }

        foreach ($sorting as $field => $order) {
            $qb = $qb->addOrderBy("t.$field", strtoupper($order));
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return (new Paginator($qb->getQuery()))->setUseOutputWalkers(false);;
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
