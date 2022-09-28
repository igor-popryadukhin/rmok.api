<?php

namespace App\Repository;

use App\Entity\PhoneNumberResource;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method PhoneNumberResource|null find($id, $lockMode = null, $lockVersion = null)
 * @method PhoneNumberResource|null findOneBy(array $criteria, array $orderBy = null)
 * @method PhoneNumberResource[]    findAll()
 * @method PhoneNumberResource[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PhoneNumberResourceRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PhoneNumberResource::class);
    }

    public function getPlanByPhoneNumber(string $phone): ?PhoneNumberResource
    {
        try {
            return $this->createQueryBuilder('p')
                ->andWhere('p.phone_number_start < :phone')
                ->setParameter('phone', $phone)
                ->andWhere('p.phone_number_end > :phone')
                ->setParameter('phone', $phone)
                ->getQuery()
                ->getSingleResult();
        } catch (NoResultException|NonUniqueResultException $e) {
            return null;
        }
    }
}
