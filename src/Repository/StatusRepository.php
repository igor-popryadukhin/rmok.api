<?php

namespace App\Repository;

use App\Entity\Status;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Status|null find($id, $lockMode = null, $lockVersion = null)
 * @method Status|null findOneBy(array $criteria, array $orderBy = null)
 * @method Status[]    findAll()
 * @method Status[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class StatusRepository extends AbstractRepository
{
    /**
     * StatusRepository constructor.
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Status::class);
    }

    /**
     * @param string|null $name       Наименование статуса
     * @param string|null $project_id Идентификатор проекта
     */
    public function fetch(
        string|null $name = null,
        string|null $project_id = null
    ): array {
        $qb = $this->createQueryBuilder('s');
        $qb = $qb->select('s.id as id');
        $qb = $qb->addSelect('s.name as name');
        $qb = $qb->addSelect('g.color as color');
        $qb = $qb->addSelect('g.id as group_id');
        $qb = $qb->addSelect('g.name as group_name');
        $qb = $qb->addSelect('project.id as project_id');
        $qb = $qb->addSelect('project.name as project_name');

        $qb = $qb->leftJoin('s.group', 'g');
        $qb = $qb->leftJoin('s.project', 'project');

        if (!empty($name)) {
            $qb = $qb
                ->andWhere($qb->expr()->like('s.name', ':name'))
                ->setParameter('name', "%$name%");
        }

        if (!empty($project_id)) {
            $qb = $qb
                ->andWhere('s.project = :project_id')
                ->setParameter('project_id', $project_id);
        }

        return $qb->getQuery()
            ->getArrayResult();
    }
}
