<?php

namespace App\Repository;

use App\Entity\AutodialerOperator;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AutodialerOperator|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerOperator|null findOneBy(array $criteria, array $orderBy = null)
 * @method int count(array $criteria = [])
 * @method AutodialerOperator[]    findAll()
 * @method AutodialerOperator[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerOperatorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerOperator::class);
    }

    /**
     *
     * @param int $autodialerId
     *
     * @return int
     */
    public function onlineCount(int $autodialerId): int
    {
        $qb = $this->createQueryBuilder("ac");

        $qb = $qb->select($qb->expr()->countDistinct("ac.id"));
        $qb = $qb->leftJoin("ac.user", "user");

        $qb = $qb->andWhere("ac.autodialer = :autodialer_id")
            ->setParameter("autodialer_id", $autodialerId);

        // Не исключён из списка.
        $qb = $qb->andWhere("ac.excluded = :excluded")
            ->setParameter("excluded", false);

        // Все онлайн
        $qb = $qb->andWhere("user.online = :online")
            ->setParameter("online", true);

        try {
            return $qb->getQuery()->getSingleScalarResult();
        } catch (NoResultException|NonUniqueResultException $e) {
            return 0;
        }
    }

    /**
     * Вернёт количество свободных операторов в указанном автодозвоне.
     *
     * @param int $autodialerId
     *
     * @return int
     */
    public function freeCount(int $autodialerId): int
    {
        $qb = $this->createQueryBuilder("ac");
        $qb = $qb->select($qb->expr()->countDistinct("ac.id"));
        $qb = $qb->leftJoin("ac.user", "user");

        $qb = $qb->andWhere("ac.autodialer = :autodialer_id")
            ->setParameter("autodialer_id", $autodialerId);

        // Не исключён из списка.
        $qb = $qb->andWhere("ac.excluded = :excluded")
            ->setParameter("excluded", false);

        // Все не занятые
        $qb = $qb->andWhere("user.busy = :busy")
            ->setParameter("busy", false);

        $qb = $qb->andWhere("user.status = :status")
            ->setParameter("status", 1);

        // Все онлайн
        $qb = $qb->andWhere("user.online = :online")
            ->setParameter("online", true);

        try {
            return $qb->getQuery()->getSingleScalarResult();
        } catch (NoResultException|NonUniqueResultException $e) {
            return 0;
        }
    }

    /**
     * @param \Doctrine\Common\Collections\Criteria $criteria
     *
     * @return iterable<AutodialerOperator>
     * @throws \Doctrine\ORM\Query\QueryException
     */
    public function toIterable(Criteria $criteria): iterable
    {
        return $this
            ->createQueryBuilder("ac")
            ->addCriteria($criteria)
            ->getQuery()
            ->disableResultCache()
            ->toIterable();
    }

    /**
     * @param int $autodialer_id
     * @param int $user_id
     * @param int $call_count
     *
     * @return mixed
     * @throws \Doctrine\DBAL\Exception
     */
    public function insert(
        int $autodialer_id,
        int $user_id,
        int $call_count = 0
    ): mixed
    {
        $tableName = $this->getEntityManager()->getClassMetadata(AutodialerOperator::class)->getTableName();
        $fields = "autodialer_id, user_id, call_count";
        $values = ":autodialer_id, :user_id, :call_count";
        $sql = "insert into $tableName ($fields) values($values) on duplicate key update excluded=0;";
        return $this->getEntityManager()
            ->getConnection()
            ->executeQuery($sql, [
                "autodialer_id" => $autodialer_id,
                "user_id" => $user_id,
                "call_count" => $call_count,
            ]);
    }
}
