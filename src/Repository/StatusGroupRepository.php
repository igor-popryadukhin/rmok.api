<?php

namespace App\Repository;

use App\Entity\StatusGroup;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method StatusGroup|null find($id, $lockMode = null, $lockVersion = null)
 * @method StatusGroup|null findOneBy(array $criteria, array $orderBy = null)
 * @method StatusGroup[]    findAll()
 * @method StatusGroup[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class StatusGroupRepository extends ServiceEntityRepository
{
    /**
     * StatusGroupRepository constructor.
     *
     * @param ManagerRegistry $registry
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StatusGroup::class);
    }

    /**
     * Найти все статусы использую идентификатор проекта.
     *
     * @param int $project_id Идентификатор проекта.
     *
     * @return StatusGroup[] Returns an array of Status objects
     */
    public function findByProjectId(int $project_id)
    {
        return $this->createQueryBuilder("sg")
            ->leftJoin("sg.statuses", "statuses")
            ->andWhere("sg.project = :project_id")
            ->setParameter("project_id", $project_id)
            ->getQuery()
            ->setLifetime(30 * 86400) // 30 * 86400 = 30 суток
            ->getResult();
    }
}
