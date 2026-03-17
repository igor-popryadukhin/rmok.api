<?php

namespace App\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\Query\QueryException;
use Doctrine\Persistence\ManagerRegistry;

abstract class AbstractRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry, string $entityClass)
    {
        parent::__construct($registry, $entityClass);
    }

    /**
     * @param Criteria|null $criteria
     *
     * @throws QueryException
     */
    public function toIterable(Criteria|null $criteria = null): iterable
    {
        $qb = $this->createQueryBuilder('a');

        if ($criteria instanceof Criteria) {
            $qb = $qb->addCriteria($criteria);
        }

        return $qb->getQuery()
            ->disableResultCache()
            ->toIterable();
    }
}
