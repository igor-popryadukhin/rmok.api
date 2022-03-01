<?php

namespace App\Repository;

use App\Entity\PhoneNumbersPlan;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method PhoneNumbersPlan|null find($id, $lockMode = null, $lockVersion = null)
 * @method PhoneNumbersPlan|null findOneBy(array $criteria, array $orderBy = null)
 * @method PhoneNumbersPlan[]    findAll()
 * @method PhoneNumbersPlan[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PhoneNumbersPlanRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PhoneNumbersPlan::class);
    }

    /**
     * @param string $phone
     *
     * @return PhoneNumbersPlan|null
     */
    public function getPlanByPhoneNumber(string $phone): ?PhoneNumbersPlan
    {
        try {
            return $this->createQueryBuilder("p")
                ->andWhere("p.phone_number_start < :phone")
                ->setParameter("phone", $phone)
                ->andWhere("p.phone_number_end > :phone")
                ->setParameter("phone", $phone)
                ->getQuery()
                ->getSingleResult();
        } catch (NoResultException|NonUniqueResultException $e) {
            return null;
        }
    }

    /**
     * @param \Doctrine\Common\Collections\Criteria|null $criteria
     *
     * @return iterable
     * @throws \Doctrine\ORM\Query\QueryException
     */
    public function toIterable(Criteria|null $criteria = null): iterable
    {
        $qb = $this->createQueryBuilder("c");

        if ($criteria instanceof Criteria) {
            $qb = $qb->addCriteria($criteria);
        }

        return $qb->getQuery()
            ->disableResultCache()
            ->toIterable();
    }
}
