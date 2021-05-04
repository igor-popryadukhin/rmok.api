<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Src\Entity\UserRole;

/**
 * @method UserRole|null find($id, $lockMode = null, $lockVersion = null)
 * @method UserRole|null findOneBy(array $criteria, array $orderBy = null)
 * @method UserRole[]    findAll()
 * @method UserRole[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserRoleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserRole::class);
    }


    /**
     * @param int $organization_id
     *
     * @param int $offset
     * @param int $count
     *
     * @return int|mixed|string
     */
    /*
     * [AlexZ] TODO: закомментировал т.к. никогде не используется
    public function findByOrganizationId(int $organization_id, $offset = 0, $count = 1000)
    {
            return $this->createQueryBuilder("r")
                ->andWhere("r.organization = :organization_id")
                ->setParameter("organization_id", $organization_id)
                ->setFirstResult($offset)
                ->setMaxResults($count)
                ->setLifetime(3600)
                ->getQuery()
                ->getResult();
    }
    */


}
