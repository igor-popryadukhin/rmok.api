<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;
use Src\Entity\ContactHistory;

/**
 * @method ContactHistory|null find($id, $lockMode = null, $lockVersion = null)
 * @method ContactHistory|null findOneBy(array $criteria, array $orderBy = null)
 * @method ContactHistory[]    findAll()
 * @method ContactHistory[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactHistoryRepository extends ServiceEntityRepository
{
    private int $lastQueryCount = 0;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactHistory::class);
    }

	/**
	 * @param int $contact_id
	 * @param string $type
	 * @param int $offset
	 * @param int $count
	 * @return int|mixed|string
	 */
    public function findByContactId(int $contact_id, $type = null, int $offset = 0, int $count = 100)
    {
        $qb = $this->createQueryBuilder("ch");
        $qb = $qb->leftJoin("ch.contact", "contact")->addSelect("contact");

        $qb->andWhere("ch.contact = :contact_id")
            ->setParameter("contact_id", $contact_id);

        if ($type) {
			$qb->andWhere("ch.type = :type")->setParameter("type", $type);
		}

        try {
            $this->lastQueryCount = $qb
                ->select("count(ch)")
                ->getQuery()
                ->enableResultCache(3600)
                ->getSingleScalarResult();
        } catch (NoResultException $e) {
            $this->lastQueryCount = 0;
        } catch (NonUniqueResultException $e) {
            $this->lastQueryCount = 0;
        }

        $qb = $qb->addOrderBy("ch.start_time", "DESC");
        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return $qb->select("ch")
            ->getQuery()
            ->getResult();
    }

    public function findByUserId(int $user_id, int $offset = 0, int $count = 100)
    {
        $qb = $this->createQueryBuilder("ch");
        $qb = $qb->leftJoin("ch.contact", "contact")->addSelect("contact");

        $qb->andWhere("ch.user = :user_id")
            ->setParameter("user_id", $user_id);

        try {
            $this->lastQueryCount = $qb
                ->select("count(ch)")
                ->getQuery()
                ->enableResultCache(3600)
                ->getSingleScalarResult();
        } catch (NoResultException $e) {
            $this->lastQueryCount = 0;
        } catch (NonUniqueResultException $e) {
            $this->lastQueryCount = 0;
        }

        $qb = $qb->addOrderBy("ch.start_time", "DESC");
        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return $qb->select("ch")
            ->getQuery()
            ->getResult();
    }

    /*
    public function findOneBySomeField($value): ?ContactHistory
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
