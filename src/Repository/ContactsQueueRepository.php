<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Src\Entity\ContactsQueue;

/**
 * @method ContactsQueue|null find($id, $lockMode = null, $lockVersion = null)
 * @method ContactsQueue|null findOneBy(array $criteria, array $orderBy = null)
 * @method ContactsQueue[]    findAll()
 * @method ContactsQueue[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactsQueueRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactsQueue::class);
    }

    // /**
    //  * @return ContactsQueue[] Returns an array of ContactsQueue objects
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
    public function findOneBySomeField($value): ?ContactsQueue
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
