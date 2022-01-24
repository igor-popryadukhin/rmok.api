<?php

namespace App\Repository;

use App\Entity\AutodialerCallResultProcessingRule;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AutodialerCallResultProcessingRule|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerCallResultProcessingRule|null findOneBy(array $criteria, array $orderBy = null)
 * @method AutodialerCallResultProcessingRule[]    findAll()
 * @method AutodialerCallResultProcessingRule[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerRepeatCallSettingsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerCallResultProcessingRule::class);
    }

    /**
     * @return \Doctrine\ORM\Tools\Pagination\Paginator
     */
    public function getAll(): Paginator
    {
        return new Paginator($this
            ->createQueryBuilder("ad")
            ->getQuery());
    }

    /**
     * @param ...$params
     *
     * @return iterable
     * @throws \Doctrine\ORM\Query\QueryException
     */
    public function toIterable(...$params): iterable
    {
        $qb = $this->createQueryBuilder("ad");

        return $qb->getQuery()
            ->disableResultCache()
            ->toIterable();
    }
}
