<?php

namespace Src\Repository;

use DatePeriod;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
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
     * @param DatePeriod $planned_for
     * @param int        $performer_id Идентификатор пользователя в системе
     * @param int        $contact_id
     * @param int        $project_id
     * @param int        $status_id
     * @param string     $state
     * @param string     $q
     * @param int        $offset
     * @param int        $count
     *
     * @param array      $options
     *
     * @return ObjectResult
     */
    public function findTasks(
        DatePeriod $planned_for = null,
        int $performer_id = 0,
        int $contact_id = 0,
        int $project_id = 0,
        int $status_id = 0,
        string $state = "all",
        string $q = "",
        int $offset = 0,
        int $count = 100,
        array $options = []
    )
    {
        $available_states = array_merge(["all"], TaskStateType::toArray()); // Доступные варианты

        if (!in_array($state, $available_states)) {
            throw new InvalidArgumentException(sprintf("Invalid argument \"%s\", available values [%s]", $available_states, implode(", ", $available_states)));
        }

        $qb = $this->createQueryBuilder("t");
        $qb = $qb->select();
//				$qb = $qb->distinct(true);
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

        if (array_key_exists("created_at", $options)) {
            $qb = $qb->andWhere("t.created_at = :created_at")
                ->setParameter("created_at", $options["created_at"]);
        }

        try {
            $lastQueryCount = $qb
                ->select("count(DISTINCT t.id)")
                ->getQuery()
                ->enableResultCache(3600)
                ->getSingleScalarResult();
        } catch (NoResultException | NonUniqueResultException $e) {
            $lastQueryCount = 0;
        }

        if ($count > 1000) {
            $count = 1000;
        }

        // Сортировка
        if (array_key_exists("order_by", $options)) {
            foreach ($options["order_by"] as $key => $order) {
                $qb = $qb->addOrderBy("t.$key", $order);
            }
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return new ObjectResult($lastQueryCount, $qb->select("t")
            ->getQuery()
            ->getResult());
    }


    /**
     * @param DatePeriod|null $planned_for
     * @param string          $state
     * @param int             $performer_id Идентификатор пользователя в системе
     * @param int             $contact_id   Идентификатор контакта
     * @param int             $project_id   Идентификатор проекта
     *
     * @param int             $status_id
     *
     * @return int
     */
    public function calcCount(
        ?DatePeriod $planned_for = null,
        string $state = "all",
        int $performer_id = 0,
        int $contact_id = 0,
        int $project_id = 0,
        int $status_id = 0
    )
    {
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
