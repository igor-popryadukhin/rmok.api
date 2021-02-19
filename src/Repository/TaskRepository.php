<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;
use Src\Classes\ObjectResult;
use Src\Entity\Task;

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
	 * @param int $performer_id Идентификатор пользователя в системе
	 * @param int $offset
	 * @param int $count
	 *
	 * @return ObjectResult
	 */
    public function findByUserId(int $performer_id, int $offset = 0, int $count = 100): ObjectResult
		{
		$qb = $this->createQueryBuilder("t");

		$qb = $qb->andWhere("t.performer = :performer_id")->setParameter("performer_id", $performer_id);

		try {
			$lastQueryCount = $qb
				->select("count(t)")
				->getQuery()
				->enableResultCache(3600)
				->getSingleScalarResult();
		} catch (NoResultException | NonUniqueResultException $e) {
			$lastQueryCount = 0;
		}

				if ($count > 1000) { $count = 1000; }

		$qb = $qb->addOrderBy("t.done", "ASC");
		$qb = $qb->addOrderBy("t.planned_for", "ASC");

		$qb = $qb->setFirstResult($offset);
		$qb = $qb->setMaxResults($count);

		return new ObjectResult($lastQueryCount, $qb->select("t")
			->getQuery()
			->getResult());
    }

		/**
		 * @param int $performer_id Идентификатор пользователя в системе
		 * @param int $contact_id
		 * @param int $project_id
		 * @param int $offset
		 * @param int $count
		 *
		 * @return ObjectResult
		 */
	public function findTasks(int $performer_id = 0, int $contact_id = 0, int $project_id = 0, int $offset = 0, int $count = 100): ObjectResult
	{
		$qb = $this->createQueryBuilder("t");

		if ($performer_id > 0) {
				$qb = $qb->andWhere("t.performer = :performer_id")->setParameter("performer_id", $performer_id);
		}

		if ($contact_id > 0) {
				$qb = $qb->andWhere("t.contact = :contact_id")->setParameter("contact_id", $contact_id);
		}

		if ($project_id > 0) {
				$qb = $qb->andWhere("t.project = :project_id")->setParameter("project_id", $project_id);
		}

		try {
			$lastQueryCount = $qb
				->select("count(t)")
				->getQuery()
				->enableResultCache(3600)
				->getSingleScalarResult();
		} catch (NoResultException | NonUniqueResultException $e) {
				$lastQueryCount = 0;
		}

			if ($count > 1000) { $count = 1000; }

		$qb = $qb->addOrderBy("t.done", "ASC");
		$qb = $qb->addOrderBy("t.planned_for", "ASC");

		$qb = $qb->setFirstResult($offset);
		$qb = $qb->setMaxResults($count);

		return new ObjectResult($lastQueryCount, $qb->select("t")
			->getQuery()
			->getResult());
	}


	/**
	 * @param int $performer_id Идентификатор пользователя в системе
	 * @param int $offset
	 * @param int $count
	 *
	 * @return int|mixed|string
	 */
	public function findByUserIdNotDone(int $performer_id, int $offset = 0, int $count = 100)
	{
		$qb = $this->createQueryBuilder("t");

		$qb = $qb->andWhere("t.performer = :performer_id")->setParameter("performer_id", $performer_id);
		$qb = $qb->andWhere("t.done = :done")->setParameter("done", false);

		try {
			$this->lastQueryCount = $qb
				->select("count(t)")
				->getQuery()
				->enableResultCache(3600)
				->getSingleScalarResult();
		} catch (NoResultException | NonUniqueResultException $e) {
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


	/**
	 * @return int
	 */
	public function getLastQueryCount(): int
	{
		return $this->lastQueryCount;
	}
}
