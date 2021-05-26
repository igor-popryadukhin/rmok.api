<?php

namespace Src\Repository;

use DatePeriod;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use InvalidArgumentException;
use Src\Classes\ObjectResult;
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
    public function findTasks(array $params = [])
    {
        $planned_for = key_exists("planned_for", $params) ? $params["planned_for"] : null;
        $performer_id = key_exists("performer_id", $params) ? (int)$params["performer_id"] : 0;
        $contact_id = key_exists("contact_id", $params) ? (int)$params["contact_id"] : 0;
        $project_id = key_exists("project_id", $params) ? (int)$params["project_id"] : 0;
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
        $state = key_exists("state", $params) ? (string)$params["state"] : "";
        $q = key_exists("q", $params) ? (string)$params["q"] : "";
        $offset = key_exists("offset", $params) ? (int)$params["offset"] : 0;
        $count = key_exists("count", $params) ? (int)$params["count"] : 100;

        $order_by = key_exists("order_by", $params) ? (array)$params["order_by"] : [];

        $available_states = array_merge(["all"], TaskStateType::toArray()); // Доступные варианты

        if (!in_array($state, $available_states)) {
            throw new InvalidArgumentException(sprintf("Invalid argument \"%s\", available values [%s]", $available_states, implode(", ", $available_states)));
        }

        $qb = $this->createQueryBuilder("t");
        $qb = $qb->select();
        $qb = $qb->leftJoin("t.contact", "contact");

        if ($planned_for instanceof DatePeriod) {
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("t.planned_for", ":planned_for_start", ":planned_for_end")
                )->setParameter("planned_for_start", $planned_for->getStartDate())
                ->setParameter("planned_for_end", $planned_for->getEndDate());
        }

        if ($performer_id > 0) {
            $qb = $qb->andWhere("t.performer = :performer_id")->setParameter("performer_id", $performer_id);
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

        if (strlen($q) > 0) {
            // Разбиение на слова
            // Ищем каждое слово отдельно
            $conditions = [];
            $q_array = preg_split("/\s+/", $q);
            $orX = $qb->expr()->orX();
            foreach ($q_array as $key => $match) {
                $conditions[] = "t.description LIKE :q_$key";
            }

            $orX->addMultiple($conditions);

            $qb = $qb->andWhere($orX);

            foreach ($q_array as $key => $match) {
                $qb = $qb->setParameter("q_$key", "%$match%");
            }
        }

        if ($status_id > 0) {
            $qb = $qb->andWhere("contact.last_status = :status_id")->setParameter("status_id", $status_id);
        }

        foreach ($order_by as $field => $order) {
            $qb = $qb->addOrderBy($field, strtoupper($order));
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return new Paginator($qb->getQuery());
    }


    /**
     * @param array $params
     *
     * @return int
     */
    public function calcCount(array $params)
    {
        $planned_for = key_exists("planned_for", $params) ? $params["planned_for"] : null;
        $performer_id = key_exists("performer_id", $params) ? (int)$params["performer_id"] : 0;
        $contact_id = key_exists("contact_id", $params) ? (int)$params["contact_id"] : 0;
        $project_id = key_exists("project_id", $params) ? (int)$params["project_id"] : 0;
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
        $state = key_exists("state", $params) ? (string)$params["state"] : "";

        $qb = $this->createQueryBuilder("t")->select("count(t.state)");
        $qb = $qb->select($qb->expr()->countDistinct("t"));

        if ($performer_id > 0) {
            $qb = $qb->andWhere("t.performer = :performer_id")->setParameter("performer_id", $performer_id);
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
            $qb = $qb->leftJoin("contact.history", "contact_history");
            $qb = $qb->andWhere("contact_history.status = :status_id")
                ->setParameter("status_id", $status_id);
        }

        try {
            return (integer)$qb->getQuery()->getSingleScalarResult();
        } catch (NoResultException $e) {
            return 0;
        } catch (NonUniqueResultException $e) {
            return 0;
        }
    }
}
