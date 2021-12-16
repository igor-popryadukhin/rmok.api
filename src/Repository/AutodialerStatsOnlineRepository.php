<?php

namespace App\Repository;

use App\Entity\AutodialerStatsOnline;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AutodialerStatsOnline|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerStatsOnline|null findOneBy(array $criteria, array $orderBy = null)
 * @method AutodialerStatsOnline[]    findAll()
 * @method AutodialerStatsOnline[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerStatsOnlineRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerStatsOnline::class);
    }

    /**
     * @return \Doctrine\ORM\Tools\Pagination\Paginator
     */
    public function getAll(): Paginator
    {
        return new Paginator($this
            ->createQueryBuilder("aso")
            ->getQuery());
    }

    /**
     * @return iterable
     * @throws \Doctrine\ORM\Query\QueryException
     */
    public function toIterable(): iterable
    {
        return $this
            ->createQueryBuilder("aso")
            ->getQuery()
            ->disableResultCache()
            ->toIterable();
    }
}
