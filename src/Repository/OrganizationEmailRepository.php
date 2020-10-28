<?php

namespace App\Repository;

use App\Entity\OrganizationEmail;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method OrganizationEmail|null find($id, $lockMode = null, $lockVersion = null)
 * @method OrganizationEmail|null findOneBy(array $criteria, array $orderBy = null)
 * @method OrganizationEmail[]    findAll()
 * @method OrganizationEmail[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OrganizationEmailRepository extends ServiceEntityRepository
{
    private int $lastQueryCount = 0;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OrganizationEmail::class);
    }

    /**
     * @return int
     */
    public function getLastQueryCount(): int
    {
        return $this->lastQueryCount;
    }
}
