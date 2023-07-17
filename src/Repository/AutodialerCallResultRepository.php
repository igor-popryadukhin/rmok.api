<?php

namespace App\Repository;

use App\Entity\AutodialerCallResult;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AutodialerCallResult|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerCallResult|null findOneBy(array $criteria, array $orderBy = null)
 * @method AutodialerCallResult[]    findAll()
 * @method AutodialerCallResult[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerCallResultRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerCallResult::class);
    }

    public function getAll(): Paginator
    {
        return new Paginator($this
            ->createQueryBuilder('auc')
            ->getQuery());
    }

    public function getGrouped(int $paramId, int $max = 100): array
    {
        $qb = $this->createQueryBuilder('acr');

        $qb = $qb->select('acr.reason');
        $qb = $qb->addSelect('count(acr.reason) as value');
        $qb = $qb->andWhere('acr.ratio_calculated = :ratio_calculated')
            ->setParameter('ratio_calculated', false);
        $qb = $qb->andWhere('acr.params = :param_id')
            ->setParameter('param_id', $paramId);
        $qb = $qb->groupBy('acr.reason');
        $qb = $qb->setMaxResults($max);

        return $qb->getQuery()->getArrayResult();
    }

    /**
     * @deprecated
     */
    public function getGroupedById(int $callId): array
    {
        $qb = $this->createQueryBuilder('acr');

        $qb = $qb->select('acr.reason');
        $qb = $qb->addSelect('count(acr.reason) as value');

        $qb = $qb->andWhere('acr.call = :call_id')
            ->setParameter('call_id', $callId);

        $qb = $qb->groupBy('acr.reason');

        return $qb->getQuery()->getArrayResult();
    }
}
