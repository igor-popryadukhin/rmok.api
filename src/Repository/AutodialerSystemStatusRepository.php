<?php

namespace App\Repository;

use App\Entity\AutodialerSystemStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AutodialerSystemStatus|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerSystemStatus|null findOneBy(array $criteria, array $orderBy = null)
 * @method AutodialerSystemStatus[]    findAll()
 * @method AutodialerSystemStatus[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerSystemStatusRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerSystemStatus::class);
    }

    /**
     * @return \Doctrine\ORM\Tools\Pagination\Paginator
     */
    public function getAll(): Paginator
    {
        return new Paginator($this
            ->createQueryBuilder("ass")
            ->getQuery());
    }

    /**
     * @param \Doctrine\Common\Collections\Criteria|null $criteria
     *
     * @return iterable<AutodialerSystemStatus>
     * @throws \Doctrine\ORM\Query\QueryException
     */
    public function toIterable(?Criteria $criteria = null): iterable
    {
        $qb = $this->createQueryBuilder("acrr");

        if ($criteria instanceof Criteria) {
            $qb = $qb->addCriteria($criteria);
        }

        return $qb->getQuery()->toIterable();
    }
}
