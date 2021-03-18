<?php

namespace Src\Repository;

use Src\Entity\StatsActivity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method StatsActivity|null find($id, $lockMode = null, $lockVersion = null)
 * @method StatsActivity|null findOneBy(array $criteria, array $orderBy = null)
 * @method StatsActivity[]    findAll()
 * @method StatsActivity[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class StatsActivityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StatsActivity::class);
    }

    // /**
    //  * @return StatsActivity[] Returns an array of StatsActivity objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('s.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?StatsActivity
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
