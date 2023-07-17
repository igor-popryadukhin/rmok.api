<?php

namespace App\Repository;

use App\Entity\AutodialerStatsOnline;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AutodialerStatsOnline|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerStatsOnline|null findOneBy(array $criteria, array $orderBy = null)
 * @method AutodialerStatsOnline[]    findAll()
 * @method AutodialerStatsOnline[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerStatsOnlineRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerStatsOnline::class);
    }

    public function getAll(): Paginator
    {
        return new Paginator($this
            ->createQueryBuilder('aso')
            ->getQuery());
    }
}
