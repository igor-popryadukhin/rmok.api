<?php

namespace App\Repository;

use App\Entity\ChatMessengerIntegration;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ChatMessengerIntegration|null find($id, $lockMode = null, $lockVersion = null)
 * @method ChatMessengerIntegration|null findOneBy(array $criteria, array $orderBy = null)
 * @method ChatMessengerIntegration[]    findAll()
 * @method ChatMessengerIntegration[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ChatMessengerIntegrationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ChatMessengerIntegration::class);
    }

    // /**
    //  * @return ChatMessengerSetting[] Returns an array of ChatMessengerSetting objects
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
    public function findOneBySomeField($value): ?ChatMessengerSetting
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
