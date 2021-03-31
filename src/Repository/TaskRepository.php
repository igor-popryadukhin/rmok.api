<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query\AST\ConditionalFactor;
use Doctrine\Persistence\ManagerRegistry;
use InvalidArgumentException;
use Src\Classes\ObjectResult;
use Src\DBAL\TaskStateType;
use Src\Entity\Task;
use function Doctrine\ORM\QueryBuilder;

/**
 * @method Task|null find($id, $lockMode = null, $lockVersion = null)
 * @method Task|null findOneBy(array $criteria, array $orderBy = null)
 * @method Task[]    findAll()
 * @method Task[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TaskRepository extends ServiceEntityRepository
{

		public function __construct(ManagerRegistry $registry)
		{
				parent::__construct($registry, Task::class);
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
		public function findTasks(
			int $performer_id = 0,
			int $contact_id = 0,
			int $project_id = 0,
			string $state = "all",
			string $q = "",
			int $offset = 0,
			int $count = 100,
			array $options = []
		)
		{
				$available_states = array_merge(["all"], TaskStateType::toArray()); // Доступные варианты

				if (!in_array($state, $available_states)) {
						throw new InvalidArgumentException(sprintf("Invalid argument \"%s\", available values [%s]", $available_states, implode(", ", $available_states)));
				}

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

				if ($state == "done") {
						$qb = $qb->andWhere("t.state = :state")
							->setParameter("state", TaskStateType::convert($state));
				} else if ($state == "pending") {
						$qb = $qb->andWhere("t.state = :state")
							->setParameter("state", TaskStateType::convert($state));
				}

				if (strlen($q) > 0) {
						// Разбиение на слова
						// Ищем каждое слово отдельно
						$conditions = [];
						$q_array = preg_split("/\s+/", $q);
						$orX = $qb->expr()->orX();
						foreach ($q_array as $key => $match) {
								$conditions[] = "t.description LIKE :q_$key";
						}

						$orX->addMultiple($conditions);

						$qb = $qb->andWhere($orX);

						foreach ($q_array as $key => $match) {
								$qb = $qb->setParameter("q_$key", "%$match%");
						}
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

				if ($count > 1000) {
						$count = 1000;
				}

				// Сортировка
				if (array_key_exists("order_by", $options)) {
						foreach ($options["order_by"] as $key => $order) {
								$qb = $qb->addOrderBy("t.$key", $order);
						}
				}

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
		 *
		 * @return ObjectResult
		 */
		public function calcCount(
			int $performer_id = 0,
			int $contact_id = 0,
			int $project_id = 0
		)
		{
				$qb = $this->createQueryBuilder("t")
					->select("t.state, count(t.state) total");

				if ($performer_id > 0) {
						$qb = $qb->andWhere("t.performer = :performer_id")->setParameter("performer_id", $performer_id);
				}

				if ($contact_id > 0) {
						$qb = $qb->andWhere("t.contact = :contact_id")->setParameter("contact_id", $contact_id);
				}

				if ($project_id > 0) {
						$qb = $qb->andWhere("t.project = :project_id")->setParameter("project_id", $project_id);
				}

				$qb = $qb->addGroupBy("t.state");

				return $qb->getQuery()->getArrayResult();
		}
}
