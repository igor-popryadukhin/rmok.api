<?php

namespace App\Repository;

use App\Entity\CommunicationQuality;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method CommunicationQuality|null find($id, $lockMode = null, $lockVersion = null)
 * @method CommunicationQuality|null findOneBy(array $criteria, array $orderBy = null)
 * @method CommunicationQuality[]    findAll()
 * @method CommunicationQuality[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CommunicationQualityRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CommunicationQuality::class);
    }
}
