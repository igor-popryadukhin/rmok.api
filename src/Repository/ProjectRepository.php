<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use InvalidArgumentException;
use Src\Classes\ObjectResult;
use Src\Entity\Project;

/**
 * @method Project|null find($id, $lockMode = null, $lockVersion = null)
 * @method Project|null findOneBy(array $criteria, array $orderBy = null)
 * @method Project[]    findAll()
 * @method Project[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ProjectRepository extends ServiceEntityRepository
{

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    /**
     * @param array $params
     *
     * @return Paginator
     */
    public function findProjects($params = [])
    {
        $q = (string)$params["q"] ?? "";
        $member_id = (string)$params["member_id"] ?? 0;
        $offset = (integer)$params["offset"] ?? 0;
        $count = (integer)$params["count"] ?? 100;

        $qb = $this->createQueryBuilder("p");

        if (!empty($q)) {
            $qb = $qb
                ->orWhere("p.name like :name")->setParameter("name", "%$q%")
                ->orWhere("p.description like :description")->setParameter("description", "%$q%");
        }

        if ($member_id > 0) {
            $qb = $qb->leftJoin("p.members", "members");
            $qb = $qb->andWhere("members.id = :member_id")
                ->setParameter("member_id", $member_id);
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return new Paginator($qb->getQuery());
    }

    /**
     * Поиск проектов по идентификатору пользователя
     *
     * @param int $user_id
     * @param int $offset
     * @param int $count
     *
     * @return ObjectResult
     */
    public function findByUserId(int $user_id, $offset = 0, int $count = 100): ObjectResult
    {
        $qb = $this->createQueryBuilder("p");
        $qb = $qb->leftJoin("p.members", "members");
        $qb = $qb->andWhere("members.id = :member_id")->setParameter("member_id", $user_id);

        try {
            $lastQueryCount = $qb
                ->select("count(p)")
                ->getQuery()
                ->enableResultCache(3600)
                ->getSingleScalarResult();
        } catch (NoResultException | NonUniqueResultException $e) {
            $lastQueryCount = 0;
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return new ObjectResult(
            $lastQueryCount,
            $qb->select("p")
                ->getQuery()
                ->getResult()
        );
    }
}
