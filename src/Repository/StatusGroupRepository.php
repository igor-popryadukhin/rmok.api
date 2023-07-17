<?php

namespace App\Repository;

use App\Entity\StatusGroup;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method StatusGroup|null find($id, $lockMode = null, $lockVersion = null)
 * @method StatusGroup|null findOneBy(array $criteria, array $orderBy = null)
 * @method StatusGroup[]    findAll()
 * @method StatusGroup[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class StatusGroupRepository extends AbstractRepository
{
    /**
     * StatusGroupRepository constructor.
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StatusGroup::class);
    }
}
