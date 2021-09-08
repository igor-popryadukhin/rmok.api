<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Src\Entity\ContactLastStatus;

/**
 * @method ContactLastStatus|null find($id, $lockMode = null, $lockVersion = null)
 * @method ContactLastStatus|null findOneBy(array $criteria, array $orderBy = null)
 * @method ContactLastStatus[]    findAll()
 * @method ContactLastStatus[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactLastStatusRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactLastStatus::class);
    }

    // /**
    //  * @return ContactLastStatus[] Returns an array of ContactLastStatus objects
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
    public function findOneBySomeField($value): ?ContactLastStatus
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
