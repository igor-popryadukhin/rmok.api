<?php

namespace App\Repository;

use App\Entity\Task;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Task|null find($id, $lockMode = null, $lockVersion = null)
 * @method Task|null findOneBy(array $criteria, array $orderBy = null)
 * @method Task[]    findAll()
 * @method Task[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TaskRepository extends ServiceEntityRepository
{
	private int $lastQueryCount;

	public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Task::class);
    }


	/**
	 * @param int $user_id
	 * @param int $offset
	 * @param int $count
	 * @return int|mixed|string
	 */
    public function findByUserId(int $user_id, int $offset = 0, int $count = 100)
    {
		$qb = $this->createQueryBuilder("t");

		$qb = $qb->andWhere("t.user = :user_id")->setParameter("user_id", $user_id);

		try {
			$this->lastQueryCount = $qb
				->select("count(t)")
				->getQuery()
				->enableResultCache(3600)
				->getSingleScalarResult();
		} catch (NoResultException $e) {
			$this->lastQueryCount = 0;
		} catch (NonUniqueResultException $e) {
			$this->lastQueryCount = 0;
		}

		if ($count > 1000) { $count = 1000; }

		$qb = $qb->addOrderBy("t.done", "ASC");
		$qb = $qb->addOrderBy("t.planned_for", "ASC");

		$qb = $qb->setFirstResult($offset);
		$qb = $qb->setMaxResults($count);

		return $qb->select("t")
			->getQuery()
			->getResult();
    }

	/**
	 * @param int $user_id
	 * @param int $contact_id
	 * @param int $offset
	 * @param int $count
	 * @return int|mixed|string
	 */
	public function findByUserIdAndContactId(int $user_id, int $contact_id, int $offset = 0, int $count = 100)
	{
		$qb = $this->createQueryBuilder("t");

		$qb = $qb->andWhere("t.user = :user_id")->setParameter("user_id", $user_id);
		$qb = $qb->andWhere("t.contact = :contact_id")->setParameter("contact_id", $contact_id);

		try {
			$this->lastQueryCount = $qb
				->select("count(t)")
				->getQuery()
				->enableResultCache(3600)
				->getSingleScalarResult();
		} catch (NoResultException $e) {
			$this->lastQueryCount = 0;
		} catch (NonUniqueResultException $e) {
			$this->lastQueryCount = 0;
		}

		if ($count > 1000) { $count = 1000; }

		$qb = $qb->addOrderBy("t.done", "ASC");
		$qb = $qb->addOrderBy("t.planned_for", "ASC");

		$qb = $qb->setFirstResult($offset);
		$qb = $qb->setMaxResults($count);

		return $qb->select("t")
			->getQuery()
			->getResult();
	}


	/**
	 * @param int $user_id
	 * @param int $offset
	 * @param int $count
	 * @return int|mixed|string
	 */
	public function findByUserIdNotDone(int $user_id, int $offset = 0, int $count = 100)
	{
		$qb = $this->createQueryBuilder("t");

		$qb = $qb->andWhere("t.user = :user_id")->setParameter("user_id", $user_id);
		$qb = $qb->andWhere("t.done = :done")->setParameter("done", false);

		try {
			$this->lastQueryCount = $qb
				->select("count(t)")
				->getQuery()
				->enableResultCache(3600)
				->getSingleScalarResult();
		} catch (NoResultException $e) {
			$this->lastQueryCount = 0;
		} catch (NonUniqueResultException $e) {
			$this->lastQueryCount = 0;
		}

		if ($count > 1000) { $count = 1000; }

		$qb = $qb->orderBy("t.created_at", "ASC");
		$qb = $qb->setFirstResult($offset);
		$qb = $qb->setMaxResults($count);

		return $qb->select("t")
			->getQuery()
			->getResult();
	}



	/*
	public function findOneBySomeField($value): ?Task
	{
		return $this->createQueryBuilder('t')
			->andWhere('t.exampleField = :val')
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
