<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;
use Src\Entity\Project;

/**
 * @method Project|null find($id, $lockMode = null, $lockVersion = null)
 * @method Project|null findOneBy(array $criteria, array $orderBy = null)
 * @method Project[]    findAll()
 * @method Project[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ProjectRepository extends ServiceEntityRepository
{
    /**
     * @var int|mixed|string
     */
    private $lastQueryCount;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    /**
     * @param string $q
     * @param int $organization_id
     * @param int $offset
     * @param int $count
     * @return int|mixed|string
     */
    public function findProjects(string $q = '', int $organization_id = 0, $offset = 0, int $count = 100)
    {
        $qb = $this->createQueryBuilder('p');

        if (!empty($q)) {
            $qb = $qb->leftJoin("p.organization", "organization");
            $qb = $qb
                ->orWhere("p.name like :name")->setParameter("name", "%$q%")
                ->orWhere("p.comment like :comment")->setParameter("comment", "%$q%");
        }

        if ($organization_id > 0) {
            $qb = $qb->andWhere("p.organization = :organization_id")
                ->setParameter("organization_id", $organization_id);
        }

        try {
            $this->lastQueryCount = $qb
                ->select("count(p)")
                ->getQuery()
                ->enableResultCache(3600)
                ->getSingleScalarResult();
        } catch (NoResultException $e) {
            $this->lastQueryCount = 0;
        } catch (NonUniqueResultException $e) {
            $this->lastQueryCount = 0;
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return $qb->select("p")
            ->getQuery()
            ->getResult();
    }

    /**
     * @param int $user_id
     * @param int $offset
     * @param int $count
     * @return int|mixed|string
     */
    public function findByUserId(int $user_id, $offset = 0, int $count = 100)
    {
        $qb = $this->createQueryBuilder('p');
        $qb = $qb->leftJoin("p.users", "users");
        $qb = $qb->andWhere("users.id = :user_id")->setParameter("user_id", $user_id);

        try {
            $this->lastQueryCount = $qb
                ->select("count(p)")
                ->getQuery()
                ->enableResultCache(3600)
                ->getSingleScalarResult();
        } catch (NoResultException $e) {
            $this->lastQueryCount = 0;
        } catch (NonUniqueResultException $e) {
            $this->lastQueryCount = 0;
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return $qb->select("p")
            ->getQuery()
            ->getResult();
    }

    /*
    public function findOneBySomeField($value): ?Project
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
    /**
     * @return int|mixed|string
     */
    public function getLastQueryCount()
    {
        return $this->lastQueryCount;
    }
}
