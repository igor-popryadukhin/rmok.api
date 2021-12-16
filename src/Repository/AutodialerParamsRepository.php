<?php

namespace App\Repository;

use App\DBAL\AutodialerProcessStatusType;
use App\Entity\Autodialer;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Autodialer|null find($id, $lockMode = null, $lockVersion = null)
 * @method Autodialer|null findOneBy(array $criteria, array $orderBy = null)
 * @method Autodialer[]    findAll()
 * @method Autodialer[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerParamsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Autodialer::class);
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

        if (isset($params["status"])) {
            $qb = $qb->andWhere("ad.status = :status")
                ->setParameter("status", AutodialerProcessStatusType::convertToDBValue($params["status"]));
        }

        return $qb->getQuery()
            ->disableResultCache()
            ->toIterable();
    }
}
