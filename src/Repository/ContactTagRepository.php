<?php

namespace App\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\ContactTag;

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


    /**
     * @param string $q
     *
     * @param int    $offset
     * @param int    $count
     *
     * @return Paginator
     */
    public function findTags(string $q = "", $offset = 0, $count = 100)
    {
        $qb = $this->createQueryBuilder("t");

        if (!empty($q)) {
            $qb = $qb
                ->orWhere("t.name like :name")->setParameter("name", "%$q%");
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);
        $qb = $qb->setLifetime(24 * 3600);

        return new Paginator($qb->getQuery());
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
