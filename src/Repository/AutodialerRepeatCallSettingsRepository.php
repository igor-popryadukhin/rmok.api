<?php

namespace App\Repository;

use App\Entity\AutodialerRepeatCallSettings;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AutodialerRepeatCallSettings|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerRepeatCallSettings|null findOneBy(array $criteria, array $orderBy = null)
 * @method AutodialerRepeatCallSettings[]    findAll()
 * @method AutodialerRepeatCallSettings[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerRepeatCallSettingsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerRepeatCallSettings::class);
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
