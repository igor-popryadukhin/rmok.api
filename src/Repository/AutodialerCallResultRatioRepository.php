<?php

namespace App\Repository;

use App\Entity\AutodialerCallResultRatio;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AutodialerCallResultRatio|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerCallResultRatio|null findOneBy(array $criteria, array $orderBy = null)
 * @method AutodialerCallResultRatio[]    findAll()
 * @method AutodialerCallResultRatio[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerCallResultRatioRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerCallResultRatio::class);
    }

    public function getAll(): Paginator
    {
        return new Paginator($this
            ->createQueryBuilder('acrr')
            ->getQuery());
    }
}
