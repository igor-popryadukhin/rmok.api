<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use Src\Entity\AutodialerLogs;

/**
 * @method AutodialerLogs|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerLogs|null findOneBy(array $criteria, array $orderBy = null)
 * @method AutodialerLogs[]    findAll()
 * @method AutodialerLogs[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerLogsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerLogs::class);
    }

    /**
     * @return \Doctrine\ORM\Tools\Pagination\Paginator
     */
    public function getAll(): Paginator
    {
        return new Paginator($this
            ->createQueryBuilder("al")
            ->getQuery());
    }

    /**
     * @return iterable
     * @throws \Doctrine\ORM\Query\QueryException
     */
    public function toIterable(): iterable
    {
        return $this
            ->createQueryBuilder("al")
            ->getQuery()
            ->disableResultCache()
            ->toIterable();
    }
}
