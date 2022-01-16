<?php

namespace App\Repository;

use App\Entity\SystemPermission;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method SystemPermission|null find($id, $lockMode = null, $lockVersion = null)
 * @method SystemPermission|null findOneBy(array $criteria, array $orderBy = null)
 * @method SystemPermission[]    findAll()
 * @method SystemPermission[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SystemPermissionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SystemPermission::class);
    }
}
