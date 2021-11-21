<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use Src\DBAL\AutodialerProcessStatusType;
use Src\Entity\AutodialerParams;

/**
 * @method AutodialerParams|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerParams|null findOneBy(array $criteria, array $orderBy = null)
 * @method AutodialerParams[]    findAll()
 * @method AutodialerParams[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerParamsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerParams::class);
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
