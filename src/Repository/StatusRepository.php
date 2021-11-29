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
     * Поиск статусов.
     *
     * @param string $name Наименование статуса
     * @param int    $project_id Идентификатор проекта
     *
     * @return Status[] Returns an array of Status objects
     */
    public function search(
        string $name = "",
        int $project_id = 0
    ): array
    {
        $qb = $this->createQueryBuilder("s");

        if (!empty($name)) {
            $qb = $qb
                ->andWhere($qb->expr()->like("s.name", ":name"))
                ->setParameter("name", "%$name%");
        }

        if ($project_id > 0) {
            $qb = $qb
                ->andWhere("s.project = :project_id")
                ->setParameter("project_id", $project_id);
        }

        return $qb->getQuery()
            ->setLifetime(30 * 86400) // 30 * 86400 = 30 суток
            ->getResult();
    }

}
