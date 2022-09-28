<?php

namespace App\Repository;

use App\Entity\Project;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Project|null find($id, $lockMode = null, $lockVersion = null)
 * @method Project|null findOneBy(array $criteria, array $orderBy = null)
 * @method Project[]    findAll()
 * @method Project[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ProjectRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    public function findProjects(
        string|null $q = null,
        int|null $member_id = null,
        int $offset = 0,
        int $count = 50,
    ): Paginator {
        $qb = $this->createQueryBuilder('p');

        if (!empty($q)) {
            $qb = $qb
                ->orWhere('p.name like :name')->setParameter('name', "%$q%")
                ->orWhere('p.description like :description')->setParameter('description', "%$q%");
        }

        if (!empty($member_id)) {
            $qb = $qb->leftJoin('p.members', 'members');
            $qb = $qb->andWhere('members.id = :member_id')
                ->setParameter('member_id', $member_id);
        }

        $qb->setFirstResult($offset);
        $qb->setMaxResults($count);

        return new Paginator($qb->getQuery());
    }
}
