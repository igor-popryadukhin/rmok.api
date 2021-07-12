<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Src\Entity\CallQuality;

/**
 * @method CallQuality|null find($id, $lockMode = null, $lockVersion = null)
 * @method CallQuality|null findOneBy(array $criteria, array $orderBy = null)
 * @method CallQuality[]    findAll()
 * @method CallQuality[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CallQualityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CallQuality::class);
    }

    // /**
    //  * @return CallQuality[] Returns an array of CallQuality objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('c.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?CallQuality
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
