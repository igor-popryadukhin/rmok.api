<?php

namespace Src\Repository;

use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;
use InvalidArgumentException;
use Src\Classes\ObjectResult;
use Src\Entity\Contact;
use function Doctrine\ORM\QueryBuilder;

/**
 * @method Contact|null find($id, $lockMode = null, $lockVersion = null)
 * @method Contact|null findOneBy(array $criteria, array $orderBy = null)
 * @method Contact[]    findAll()
 * @method Contact[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactRepository extends ServiceEntityRepository
{
		/** @var int */
		private int $lastQueryCount = -1;

		public function __construct(ManagerRegistry $registry)
		{
				parent::__construct($registry, Contact::class);
		}


		/**
		 * Search for contacts by owner ID
		 *
		 * @param int    $user_id
		 * @param int    $project_id
		 * @param string $q
		 * @param array  $dateRange
		 * @param array  $orderBy Пример использования $orderBy[] = ["sort" => "created_at", "order" => "DESC"];
		 * @param array  $options Дополнительные опции
		 *                        "last_call_at" => new DateTime() Выбрать все контакты, по заданной дате.
		 *                        "last_call_at" => true Выбрать все контакты, по которым были совершены звонки.
		 *                        "last_call_at" => false Выбрать все контакты, по которым не были совершены звонки.
		 *
		 *                        contact_create_date => new DateTime() Дата создания контакта
		 *
		 *                        task => "available"      Вернёт контакты у которых есть задачи.
		 *                        task => "unavailable"    Вернёт контакты у которых нет задач.
		 *                        task => "overdue"        Вернёт контакты у которых есть просроченные задачи.
		 *                        task => "not_overdue"    Вернёт контакты у которых нет просроченных задач.
		 *
		 * @param int    $offset
		 * @param int    $count
		 *
		 * @return ObjectResult
		 */
		public function findContacts(
			int $user_id = 0,
			int $project_id = 0,
			string $q = "",
			array $dateRange = [],
			array $orderBy = [],
			array $options = [],
			int $offset = 0,
			int $count = 100
		): ObjectResult
		{
				$qb = $this->createQueryBuilder("c");

				// Добавить в выборку для того, что бы повысить производительность
				$qb = $qb->leftJoin("c.organization", "organization")->addSelect("organization");
				$qb = $qb->leftJoin("c.project", "project")->addSelect("project");
				$qb = $qb->leftJoin("c.owner", "owner")->addSelect("owner");
				$qb = $qb->leftJoin("c.default_phone", "default_phone")->addSelect("default_phone");

				if (!empty($q)) {
						$qb = $qb->orWhere("c.first_name like :first_name")->setParameter("first_name", "%$q%");
						$qb = $qb->orWhere("c.last_name like :last_name")->setParameter("last_name", "%$q%");
						$qb = $qb->orWhere("c.middle_name like :middle_name")->setParameter("middle_name", "%$q%");
						$qb = $qb->orWhere("c.notes like :notes")->setParameter("notes", "%$q%");
				}

				if ($user_id > 0) {
						$qb = $qb->andWhere("owner.id = :user_id")
							->setParameter("user_id", $user_id);
				}

				if ($project_id > 0) {
						$qb = $qb->andWhere("project.id = :project_id")
							->setParameter("project_id", $project_id);
				}

				if (count($dateRange) === 2) {
						$qb = $qb->andWhere("c.created_at >= :from_created_at and c.created_at <= :to_created_at")
							->setParameter("from_created_at", $dateRange[0], Types::DATE_MUTABLE)
							->setParameter("to_created_at", $dateRange[1], Types::DATE_MUTABLE);
				}

				// Дополнительные опции
				if (is_array($options)) {
						if (array_key_exists("last_call_at", $options)) {
								if ($options["last_call_at"] instanceof DateTime) {
										throw new InvalidArgumentException("Implementation required!");
								} elseif (boolval($options["last_call_at"])) {
										// Опционально выбираем все, у которых нет NULL, принципиально отличается от предыдущего условия
										$qb->andWhere($qb->expr()->isNotNull("c.last_call_at"));
								} else {
										// Если по контакту не было совершено ни одного звонка, в базе данных будет значение NULL
										// Опционально выбираем все, у которых есть NULL
										$qb->andWhere($qb->expr()->isNull("c.last_call_at"));
								}
						}

						// Дата создания контакта
						if (array_key_exists("contact_create_date", $options)) {
								if (!$options["contact_create_date"] instanceof DateTime) {
										throw new InvalidArgumentException("Параметр contact_create_date не является объектом класса DateTime");
								}

								// Создаю диапазон времени в разрезе одной даты с 00:00:00 по 23:59:59
								$contactCreatedStart = clone $options["contact_create_date"];
								$contactCreatedStart->setTimestamp($options["contact_create_date"]->getTimestamp());
								$contactCreatedStart->setTime(0, 0, 0);

								$contactCreatedEnd = clone $options["contact_create_date"];
								$contactCreatedEnd->setTimestamp($options["contact_create_date"]->getTimestamp());
								$contactCreatedEnd->setTime(23, 59, 59);

								$qb = $qb
									->andWhere($qb
										->expr()
										->between("c.created_at", ":contact_start_created_at", ":contact_end_created_at")
									);
								$qb = $qb->setParameter("contact_start_created_at", $contactCreatedStart);
								$qb = $qb->setParameter("contact_end_created_at", $contactCreatedEnd);
						}

						// Фильтрация по задачам
						if (array_key_exists("task", $options)) {

								$available_task_arguments = ["available", "unavailable", "overdue", "not_overdue"];

								if (!in_array($options["task"], $available_task_arguments)) {
										throw new InvalidArgumentException(sprintf("Invalid argument \"%s\", available arguments [%s]", $options["task"], implode(", ", $available_task_arguments)));
								}

								$qb = $qb->leftJoin("c.tasks", "tasks");

								if ($options["task"] == "available") {

										// Выбрать контакты у которых есть задачи
										$qb = $qb->andWhere($qb->expr()->isNotNull("tasks"));
								} elseif ($options["task"] == "unavailable") {

										// Выбрать контакты у которых нет задач
										$qb = $qb->andWhere($qb->expr()->isNull("tasks"));
								} elseif ($options["task"] == "overdue") {

										// Выбрать контакты с просроченными задачами
										$qb = $qb->andWhere("tasks.planned_for < :task_planned_for")
											->setParameter("task_planned_for", new DateTime());
								} elseif ($options["task"] == "not_overdue") {

										// Выбрать контакты с не просроченными задачами
										$qb = $qb->andWhere("tasks.planned_for > :task_planned_for")
											->setParameter("task_planned_for", new DateTime());
								}
						}
				}

				try {
						$lastQueryCount = $qb
							->select("count(c)")
							->getQuery()
							->enableResultCache(3600)
							->getSingleScalarResult();
				} catch (NoResultException | NonUniqueResultException $e) {
						$lastQueryCount = 0;
				}

				$qb = $qb->select("c");

				if (count($orderBy) > 0) {
						foreach ($orderBy as $item) {
								$qb = $qb->addOrderBy("c." . $item["sort"], $item["order"]);
						}
				} else {
						$qb = $qb->orderBy("c.created_at", "DESC");
				}

				$qb = $qb->setFirstResult($offset);
				$qb = $qb->setMaxResults($count);

				return new ObjectResult(
					$lastQueryCount,
					$qb->getQuery()->getResult()
				);
		}

		/**
		 * @param string $phoneNumber
		 *
		 * @return int|mixed|string
		 * @throws NonUniqueResultException
		 */
		public function findByPhoneNumber(string $phoneNumber)
		{
				$qb = $this->createQueryBuilder("c");

				$qb = $qb->leftJoin("c.phones", "phones");
				$qb = $qb->andWhere("phones.raw = :phone_number")
					->setParameter("phone_number", $phoneNumber);

				return $qb
					->setMaxResults(1)
					->getQuery()
					->getOneOrNullResult();
		}


		/**
		 * Изменить ответственного
		 *
		 * @param int $fromUserId Идентификатор ответственного (пользователя системы) от которого будут переданы контакты.
		 * @param int $toUserId Идентификатор ответственного (пользователя системы) которому будут переданы контакты.
		 *
		 * @return void
		 */
		public function moveContacts(int $fromUserId, int $toUserId)
		{
				$this->createQueryBuilder("c")
					->update()
					->set("c.owner", $toUserId)
					->where("c.owner = :user_from_id")
					->setParameter("user_from_id", $fromUserId)
					->getQuery()
					->execute();
		}

		/**
		 * @return int
		 */
		public function getLastQueryCount(): int
		{
				return $this->lastQueryCount;
		}
}
