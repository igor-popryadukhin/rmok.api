<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use Src\Entity\AutodialerUnansweredCalls;

/**
 * @method AutodialerUnansweredCalls|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerUnansweredCalls|null findOneBy(array $criteria, array $orderBy = null)
 * @method AutodialerUnansweredCalls[]    findAll()
 * @method AutodialerUnansweredCalls[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerUnansweredCallsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerUnansweredCalls::class);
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
     * @return iterable
     * @throws \Doctrine\ORM\Query\QueryException
     */
    public function toIterable(): iterable
    {
        return $this
            ->createQueryBuilder("auc")
            ->getQuery()
            ->disableResultCache()
            ->toIterable();
    }
}
