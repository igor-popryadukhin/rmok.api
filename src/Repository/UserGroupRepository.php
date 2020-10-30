<?php

namespace App\Repository;

use App\Entity\UserGroup;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method UserGroup|null find($id, $lockMode = null, $lockVersion = null)
 * @method UserGroup|null findOneBy(array $criteria, array $orderBy = null)
 * @method UserGroup[]    findAll()
 * @method UserGroup[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserGroupRepository extends ServiceEntityRepository
{
    /**
     * @var int|mixed|string
     */
    private $lastQueryCount;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserGroup::class);
    }

    /**
     * @param string $q
     * @param int $organization_id
     * @param int $offset
     * @param int $count
     * @return int|mixed|string
     */
    public function findGroups(string $q = '', int $organization_id = 0, int $offset = 0, int $count = 100)
    {
        $qb = $this->createQueryBuilder('ug');

        $qb = $qb->leftJoin("ug.organization", "organization");

        if (!empty($q)) {
            $qb = $qb
                ->orWhere("ug.name like :name")->setParameter("name", "%$q%")
                ->orWhere("organization.name like :organization_name")->setParameter("organization_name", "%$q%")
                ->orWhere("organization.sphere_activity like :sphere_activity")->setParameter("sphere_activity", "%$q%")
                ->orWhere("organization.cpp like :cpp")->setParameter("cpp", "%$q%")
                ->orWhere("organization.inn like :inn")->setParameter("inn", "%$q%");
        }

        if ($organization_id > 0) {
            $qb = $qb->andWhere("organization.id = :organization_id")
                ->setParameter("organization_id", $organization_id);
        }

        try {
            $this->lastQueryCount = $qb
                ->select("count(ug)")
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

        return $qb->select("ug")
            ->getQuery()
            ->getResult();
    }


    /**
     * @param int $team_leader_id
     * @param int $offset
     * @param int $count
     * @return int|mixed|string
     */
    public function findGroupsByTeamLeader(int $team_leader_id, int $offset = 0, int $count = 100)
    {
        $qb = $this->createQueryBuilder('ug');

        $qb = $qb->andWhere("ug.team_leader = :team_leader_id")->setParameter("team_leader_id", $team_leader_id);

        try {
            $this->lastQueryCount = $qb
                ->select("count(ug)")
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

        return $qb->select("ug")
            ->getQuery()
            ->getResult();
    }

    /**
     * @return int|mixed|string
     */
    public function getLastQueryCount()
    {
        return $this->lastQueryCount;
    }
}
