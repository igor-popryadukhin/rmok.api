<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Src\Entity\Status;

/**
 * @method Status|null find($id, $lockMode = null, $lockVersion = null)
 * @method Status|null findOneBy(array $criteria, array $orderBy = null)
 * @method Status[]    findAll()
 * @method Status[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class StatusRepository extends ServiceEntityRepository
{
    /**
     * StatusRepository constructor.
     *
     * @param ManagerRegistry $registry
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Status::class);
    }

    /**
     * Найти все статусы использую идентификатор проекта.
     *
     * @param int $project_id Идентификатор проекта.
     *
     * @return Status[] Returns an array of Status objects
     */
    public function findByProjectId(int $project_id)
    {
        return $this->createQueryBuilder("s")
            ->leftJoin("s.group", "group")
            ->andWhere("s.project = :project_id")
            ->setParameter("project_id", $project_id)
            ->getQuery()
            ->setLifetime(30 * 86400) // 30 * 86400 = 30 суток
            ->getResult();
    }

}
