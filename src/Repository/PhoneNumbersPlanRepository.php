<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;
use Src\Entity\PhoneNumbersPlan;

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
     * @param int $zoneNumber
     * @param int $phone
     *
     * @return int|mixed|string|null
     */
    public function getTimeZoneByPhones(string $zoneNumber, string $phone)
    {
        try {
            $result = $this->createQueryBuilder("p")
                ->select("p.region")
                ->where("p.zone_number = :zone")
                ->setParameter("zone", $zoneNumber)
                ->andWhere("p.phone_number_start < :phone")
                ->setParameter("phone", $phone)
                ->andWhere("p.phone_number_end > :phone")
                ->setParameter("phone", $phone)
                ->getQuery()
                ->useQueryCache(true)
                ->setLifetime(30 * 86400) // 30 * 86400 = 30 суток
                ->getSingleScalarResult();
        } catch (NoResultException | NonUniqueResultException $e) {
            $result = null;
        }
        return $result;
    }

    // /**
    //  * @return PhoneNumbersPlan[] Returns an array of PhoneNumbersPlan objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('p.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?PhoneNumbersPlan
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
