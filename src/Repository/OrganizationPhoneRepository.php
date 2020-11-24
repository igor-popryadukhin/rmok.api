<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Src\Entity\OrganizationPhone;

/**
 * @method OrganizationPhone|null find($id, $lockMode = null, $lockVersion = null)
 * @method OrganizationPhone|null findOneBy(array $criteria, array $orderBy = null)
 * @method OrganizationPhone[]    findAll()
 * @method OrganizationPhone[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OrganizationPhoneRepository extends ServiceEntityRepository
{
    private int $lastQueryCount = 0;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OrganizationPhone::class);
    }

    /**
     * @return int
     */
    public function getLastQueryCount(): int
    {
        return $this->lastQueryCount;
    }
}
