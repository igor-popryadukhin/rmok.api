<?php

namespace App\Repository;

use App\Entity\AutodialerCall;
use App\Entity\AutodialerCallResult;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AutodialerCallResult|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerCallResult|null findOneBy(array $criteria, array $orderBy = null)
 * @method AutodialerCallResult[]    findAll()
 * @method AutodialerCallResult[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerCallResultRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerCallResult::class);
    }

    /**
     * @return \Doctrine\ORM\Tools\Pagination\Paginator
     */
    public function getAll(): Paginator
    {
        return new Paginator($this
            ->createQueryBuilder("auc")
            ->getQuery());
    }

    /**
     * @param int $paramId
     * @param int $max
     *
     * @return array
     */
    public function getGrouped(int $paramId, int $max = 100): array
    {
        $qb = $this->createQueryBuilder("acr");

        $qb = $qb->select("acr.reason");
        $qb = $qb->addSelect("count(acr.reason) as value");
        $qb = $qb->andWhere("acr.ratio_calculated = :ratio_calculated")
            ->setParameter("ratio_calculated", false);
        $qb = $qb->andWhere("acr.params = :param_id")
            ->setParameter("param_id", $paramId);
        $qb = $qb->groupBy("acr.reason");
        $qb = $qb->setMaxResults($max);

        return $qb->getQuery()->getArrayResult();
    }

    /**
     * @param int $callId
     *
     * @deprecated
     * @return array
     */
    public function getGroupedById(int $callId): array
    {
        $qb = $this->createQueryBuilder("acr");

        $qb = $qb->select("acr.reason");
        $qb = $qb->addSelect("count(acr.reason) as value");

        $qb = $qb->andWhere("acr.call = :call_id")
            ->setParameter("call_id", $callId);

        $qb = $qb->groupBy("acr.reason");

        return $qb->getQuery()->getArrayResult();
    }

    /**
     * @param \Doctrine\Common\Collections\Criteria|null $criteria
     *
     * @return iterable<AutodialerCall>
     * @throws \Doctrine\ORM\Query\QueryException
     */
    public function toIterable(?Criteria $criteria = null): iterable
    {
        $qb = $this->createQueryBuilder("acr");

        if ($criteria instanceof Criteria) {
            $qb = $qb->addCriteria($criteria);
        }

        return $qb->getQuery()->toIterable();
    }
}
