<?php

namespace App\Repository;

use App\Entity\StatusGroup;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method StatusGroup|null find($id, $lockMode = null, $lockVersion = null)
 * @method StatusGroup|null findOneBy(array $criteria, array $orderBy = null)
 * @method StatusGroup[]    findAll()
 * @method StatusGroup[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class StatusGroupRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StatusGroup::class);
    }

    // /**
    //  * @return StatusGroup[] Returns an array of StatusGroup objects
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
    public function findOneBySomeField($value): ?StatusGroup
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
