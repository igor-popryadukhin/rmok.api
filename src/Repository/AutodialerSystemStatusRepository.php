<?php

namespace App\Repository;

use App\Entity\AutodialerSystemStatus;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AutodialerSystemStatus|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerSystemStatus|null findOneBy(array $criteria, array $orderBy = null)
 * @method AutodialerSystemStatus[]    findAll()
 * @method AutodialerSystemStatus[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerSystemStatusRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerSystemStatus::class);
    }

    public function getAll(): Paginator
    {
        return new Paginator($this
            ->createQueryBuilder('ass')
            ->getQuery());
    }
}
