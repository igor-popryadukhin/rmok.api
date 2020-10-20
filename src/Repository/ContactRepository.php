<?php

namespace App\Repository;

use App\Entity\Contact;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Contact|null find($id, $lockMode = null, $lockVersion = null)
 * @method Contact|null findOneBy(array $criteria, array $orderBy = null)
 * @method Contact[]    findAll()
 * @method Contact[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactRepository extends ServiceEntityRepository
{
    /** @var int  */
    private int $lastQueryCount = -1;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Contact::class);
    }


    /**
     * Search for contacts by owner ID
     * @param int $owner_id
     * @param int $offset
     * @param int $count
     * @return int|mixed|string
     */
    public function findByOwnerId(int $owner_id, int $offset = 0, int $count = 100)
    {
        $qb = $this->createQueryBuilder("c");

        $qb = $qb->andWhere("c.owner = :owner_id")->setParameter("owner_id", $owner_id);
        try {
            $this->lastQueryCount = $qb
                ->select("count(c)")
                ->getQuery()
                ->enableResultCache(3600)
                ->getSingleScalarResult();
        } catch (NoResultException $e) {
            $this->lastQueryCount = 0;
        } catch (NonUniqueResultException $e) {
            $this->lastQueryCount = 0;
        }

        $qb = $qb->select("c");
        $qb = $qb->addOrderBy("c.created_at", "DESC");
        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return $qb
            ->getQuery()
            ->getResult();
    }

    /**
     * @param string $phoneNumber
     * @return int|mixed|string
     * @throws NonUniqueResultException
     */
    public function findByPhoneNumber(string $phoneNumber)
    {
        $qb = $this->createQueryBuilder("c");

        $qb = $qb->leftJoin("c.phone_numbers", "phone_numbers");
        $qb = $qb->andWhere("phone_numbers.value = :phone_number")
            ->setParameter("phone_number", $phoneNumber);

        return $qb
            ->getQuery()
            ->getOneOrNullResult();
    }


    /*
    public function findOneBySomeField($value): ?Contact
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
    /**
     * @return int
     */
    public function getLastQueryCount(): int
    {
        return $this->lastQueryCount;
    }
}
