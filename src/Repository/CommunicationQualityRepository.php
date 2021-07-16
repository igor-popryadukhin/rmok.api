<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Src\Entity\CommunicationQuality;

/**
 * @method CommunicationQuality|null find($id, $lockMode = null, $lockVersion = null)
 * @method CommunicationQuality|null findOneBy(array $criteria, array $orderBy = null)
 * @method CommunicationQuality[]    findAll()
 * @method CommunicationQuality[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CommunicationQualityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CommunicationQuality::class);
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
