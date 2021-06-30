<?php

namespace Src\Repository;

use Doctrine\ORM\Tools\Pagination\Paginator;
use Src\Entity\ContactIntegration;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ContactIntegration|null find($id, $lockMode = null, $lockVersion = null)
 * @method ContactIntegration|null findOneBy(array $criteria, array $orderBy = null)
 * @method ContactIntegration[]    findAll()
 * @method ContactIntegration[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactIntegrationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactIntegration::class);
    }


    /**
     * @param array $criteria
     * @param array $orderBy
     * @param int   $offset
     * @param int   $count
     *
     * @return Paginator
     */
    public function get(array $criteria = [], array $orderBy = [], int $offset = 0, int $count = 50): Paginator
    {
        $project_id = (int)$criteria["project_id"] ?? 0;
        $user_id = (int)$criteria["user_id"] ?? 0;

        $qb = $this->createQueryBuilder("p");

        if ($project_id > 0) {
            $qb = $qb->andWhere("p.project = :project_id")
                ->setParameter("project_id", $project_id);
        }

        if ($user_id > 0) {
            $qb = $qb->andWhere("p.user = :user_id")
                ->setParameter("user_id", $user_id);
        }

        $qb = $qb
            ->setFirstResult($offset)
            ->setMaxResults($count);

         return new Paginator($qb->getQuery());
    }

    /*
    public function findOneBySomeField($value): ?ProjectUserIntegration
    {
        return $this->createQueryBuilder("p")
            ->andWhere("p.exampleField = :val")
            ->setParameter("val", $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
