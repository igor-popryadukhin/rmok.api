<?php

namespace App\Repository;

use App\Entity\ChatMessenger;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ChatMessenger|null find($id, $lockMode = null, $lockVersion = null)
 * @method ChatMessenger|null findOneBy(array $criteria, array $orderBy = null)
 * @method ChatMessenger[]    findAll()
 * @method ChatMessenger[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ChatMessengerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ChatMessenger::class);
    }

    // /**
    //  * @return Messengers[] Returns an array of Messengers objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('m.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Messengers
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
