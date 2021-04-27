<?php

namespace Src\Repository;

use Src\Entity\ContactTag;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ContactTag|null find($id, $lockMode = null, $lockVersion = null)
 * @method ContactTag|null findOneBy(array $criteria, array $orderBy = null)
 * @method ContactTag[]    findAll()
 * @method ContactTag[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactTagRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactTag::class);
    }

    // /**
    //  * @return ContactTag[] Returns an array of ContactTag objects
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
    public function findOneBySomeField($value): ?ContactTag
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
