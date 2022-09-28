<?php

namespace App\Repository;

use App\Entity\UserGroup;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method UserGroup|null find($id, $lockMode = null, $lockVersion = null)
 * @method UserGroup|null findOneBy(array $criteria, array $orderBy = null)
 * @method UserGroup[]    findAll()
 * @method UserGroup[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserGroupRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserGroup::class);
    }

    public function findGroups(array $params = []): Paginator
    {
        $q = $params['q'] ?? '';
        $offset = $params['offset'] ?? 0;
        $count = $params['count'] ?? 50;

        $qb = $this->createQueryBuilder('ug');

        if (!empty($q)) {
            $qb = $qb->andWhere('ug.name like :name')->setParameter('name', "%$q%");
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return new Paginator($qb->getQuery());
    }
}
