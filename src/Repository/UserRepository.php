<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method User|null find($id, $lockMode = null, $lockVersion = null)
 * @method User|null findOneBy(array $criteria, array $orderBy = null)
 * @method User[]    findAll()
 * @method User[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserRepository extends ServiceEntityRepository
{
    private int $lastQueryCount = 0;

    /**
     * UserRepository constructor.
     * @param ManagerRegistry $registry
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }


    /**
     * @param string $q
     * @param string|array|null $role
     * @param int $organization_id
     * @param int $offset
     * @param int $count
     * @return int|mixed|string
     */
    public function findUsers(string $q = '', $role = null, int $organization_id = 0, int $offset = 0, int $count = 100)
    {
        $qb = $this->createQueryBuilder('u');

        if ($organization_id > 0) {
            $qb = $qb->leftJoin("u.organization", "organization");
            $qb = $qb->andWhere("organization.id = :organization_id")
                ->setParameter("organization_id", $organization_id);
        }

        if (!empty($q)) {
            $qb
                ->orWhere("u.first_name like :first_name")->setParameter("first_name", "%$q%")
                ->orWhere("u.last_name like :last_name")->setParameter("last_name", "%$q%")
                ->orWhere("u.middle_name like :middle_name")->setParameter("middle_name", "%$q%")
                ->orWhere("u.created_at like :created_at")->setParameter("created_at", "%$q%");
        }

        if ($role != null) {
            if (is_array($role)) {
                $roles = implode(",", array_map(function ($e) { return "'$e'"; }, $role));
                $qb->leftJoin("u.role", "role")
                    ->addSelect("role")
                    ->andWhere("role.id in ($roles)");
            } else {
                $qb->leftJoin("u.role", "role")
                    ->addSelect("role")
                    ->andWhere("role.id = :role")
                    ->setParameter("role", $role);
            }
        }

        try {
            $this->lastQueryCount = $qb
                ->select("count(u)")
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

        return $qb->select("u")
            ->getQuery()
            ->getResult();
    }

    /*
    public function findOneBySomeField($value): ?User
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
    /**
     * @return int
     */
    public function getLastQueryCount(): int
    {
        return $this->lastQueryCount;
    }
}
