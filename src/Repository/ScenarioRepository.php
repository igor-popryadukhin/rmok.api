<?php

namespace App\Repository;

use App\Entity\Scenario;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Scenario|null find($id, $lockMode = null, $lockVersion = null)
 * @method Scenario|null findOneBy(array $criteria, array $orderBy = null)
 * @method Scenario[]    findAll()
 * @method Scenario[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ScenarioRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Scenario::class);
    }

    public function getAll(): Paginator
    {
        return new Paginator($this
            ->createQueryBuilder('sc')
            ->getQuery());
    }

    public function getAllByOrganization(int $id = 0): Paginator
    {
        return new Paginator($this
            ->createQueryBuilder('sc')
            ->where('sc.deleted_at IS NULL')
            ->andWhere('sc.organization = :organization_id')
            ->setParameter('organization_id', $id)
            ->getQuery());
    }
}
