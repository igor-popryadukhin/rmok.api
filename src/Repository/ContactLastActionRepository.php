<?php

namespace App\Repository;

use App\Entity\ContactLastAction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ContactLastAction|null find($id, $lockMode = null, $lockVersion = null)
 * @method ContactLastAction|null findOneBy(array $criteria, array $orderBy = null)
 * @method ContactLastAction[]    findAll()
 * @method ContactLastAction[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactLastActionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactLastAction::class);
    }

    // /**
    //  * @return ContactLastAction[] Returns an array of ContactLastAction objects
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
    public function findOneBySomeField($value): ?ContactLastAction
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
