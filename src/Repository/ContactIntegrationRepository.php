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
        $q = (string)$criteria["q"] ?? "";
        $project_id = (int)$criteria["project_id"] ?? 0;
        $user_id = (int)$criteria["user_id"] ?? 0;
        $is_active = $criteria["is_active"] ?? null;

        $qb = $this->createQueryBuilder("ci");

        $qb = $qb->leftJoin("ci.project", "ci_project");
        $qb = $qb->leftJoin("ci.user", "ci_user");

        if (!empty($q)) {
            $qb = $qb
                ->andWhere("(MATCH(ci_user.first_name, ci_user.last_name, ci_user.middle_name, ci_user.login) AGAINST(:q_user IN BOOLEAN MODE) > 0.1)")
                ->setParameter("q_user", "*$q*")
                ->addSelect("MATCH (ci_user.first_name, ci_user.last_name, ci_user.middle_name, ci_user.login) AGAINST (:q_match_index IN BOOLEAN MODE) AS HIDDEN match_index")
                ->setParameter("q_match_index", "*$q*")
                ->addOrderBy("match_index", "DESC");
        }

        if ($project_id > 0) {
            $qb = $qb->andWhere("ci.project = :project_id")
                ->setParameter("project_id", $project_id);
        }

        if ($user_id > 0) {
            $qb = $qb->andWhere("ci.user = :user_id")
                ->setParameter("user_id", $user_id);
        }

        if (!is_null($is_active)) {
            $qb = $qb->andWhere("ci.active = :active")
                ->setParameter("active", (boolean)$is_active);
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
