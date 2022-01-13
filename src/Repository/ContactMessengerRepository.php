<?php

namespace App\Repository;

use App\Entity\ContactMessenger;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ContactMessenger|null find($id, $lockMode = null, $lockVersion = null)
 * @method ContactMessenger|null findOneBy(array $criteria, array $orderBy = null)
 * @method ContactMessenger[]    findAll()
 * @method ContactMessenger[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactMessengerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactMessenger::class);
    }

    // /**
    //  * @return ContactMessenger[] Returns an array of ContactMessenger objects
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
    public function findOneBySomeField($value): ?ContactMessenger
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
