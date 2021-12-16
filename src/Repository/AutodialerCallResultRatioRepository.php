<?php

namespace App\Repository;

use App\Entity\AutodialerCall;
use App\Entity\AutodialerCallResultRatio;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AutodialerCallResultRatio|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerCallResultRatio|null findOneBy(array $criteria, array $orderBy = null)
 * @method AutodialerCallResultRatio[]    findAll()
 * @method AutodialerCallResultRatio[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerCallResultRatioRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerCallResultRatio::class);
    }

    /**
     * @return \Doctrine\ORM\Tools\Pagination\Paginator
     */
    public function getAll(): Paginator
    {
        return new Paginator($this
            ->createQueryBuilder("acrr")
            ->getQuery());
    }

    /**
     * @param \Doctrine\Common\Collections\Criteria|null $criteria
     *
     * @return iterable<AutodialerCall>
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
