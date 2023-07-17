<?php

namespace App\Repository;

use App\Entity\AutodialerCallResultProcessingRule;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AutodialerCallResultProcessingRule|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerCallResultProcessingRule|null findOneBy(array $criteria, array $orderBy = null)
 * @method AutodialerCallResultProcessingRule[]    findAll()
 * @method AutodialerCallResultProcessingRule[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerRepeatCallSettingsRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerCallResultProcessingRule::class);
    }

    public function getAll(): Paginator
    {
        return new Paginator($this
            ->createQueryBuilder('ad')
            ->getQuery());
    }
}
