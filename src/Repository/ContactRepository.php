<?php

namespace Src\Repository;

use DatePeriod;
use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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
		 * @param array  $options Дополнительные опции
		 *                        "last_call_at" => new DateTime() Выбрать все контакты, по заданной дате.
		 *                        "last_call_at" => true Выбрать все контакты, по которым были совершены звонки.
		 *                        "last_call_at" => false Выбрать все контакты, по которым не были совершены звонки.
		 *
		 *                        date_created_period => new DatePeriod() Период создания контакта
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

						// Дата создания контакта (период создания контакта)
						if (array_key_exists("date_created_period", $options)) {

								/** @var DatePeriod $date_created_period */
								$date_created_period = $options["date_created_period"];

								if (!$date_created_period instanceof DatePeriod) {
										throw new InvalidArgumentException("Параметр date_created_period не является объектом класса DatePeriod");
								}

								$qb = $qb
									->andWhere($qb
										->expr()
										->between("c.created_at", ":contact_start_created_at", ":contact_end_created_at")
									)->setParameter("contact_start_created_at", $date_created_period->getStartDate())
									->setParameter("contact_end_created_at", $date_created_period->getEndDate());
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

						// Сортировка
						if (array_key_exists("order_by", $options)) {
								foreach ($options["order_by"] as $key => $order) {
										$qb = $qb->addOrderBy("c." . $key, $order);
								}
						} else {
								$qb = $qb->orderBy("c.created_at", "DESC");
						}
				} else {
						$qb = $qb->orderBy("c.created_at", "DESC");
				}

				try {
						$lastQueryCount = $qb
							->select($qb->expr()->countDistinct("c"))
							->getQuery()
							->enableResultCache(3600)
							->getSingleScalarResult();
				} catch (NoResultException | NonUniqueResultException $e) {
						$lastQueryCount = 0;
				}

				$qb = $qb->select("c");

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

		/**
		 * Получаем контакты для экспорта в файл (xlsx, csv)
		 *
		 * @param int   $user_id
		 * @param int   $project_id
		 * @param array $targetContacts
		 * @param array $options  Дополнительные опции
		 *                        "last_call_at" => new DateTime() Выбрать все контакты, по заданной дате.
		 *                        "last_call_at" => true Выбрать все контакты, по которым были совершены звонки.
		 *                        "last_call_at" => false Выбрать все контакты, по которым не были совершены звонки.
		 *
		 *                        date_created_period => new DatePeriod() Период создания контакта
		 *
		 *                        task => "available"      Вернёт контакты у которых есть задачи.
		 *                        task => "unavailable"    Вернёт контакты у которых нет задач.
		 *                        task => "overdue"        Вернёт контакты у которых есть просроченные задачи.
		 *                        task => "not_overdue"    Вернёт контакты у которых нет просроченных задач.
		 *
		 * @return array
		 */
		public function getContactsToExport(
			int $user_id = 0,
			int $project_id = 0,
			array $targetContacts = [],
			array $options = []
		)
		{
				$qb = $this->createQueryBuilder("c");


				// Добавить в выборку для того, что бы повысить производительность
				$qb = $qb->leftJoin("c.organization", "organization")->addSelect("organization");
				$qb = $qb->leftJoin("c.project", "project")->addSelect("project");
				$qb = $qb->leftJoin("c.owner", "owner")->addSelect("owner");
				$qb = $qb->leftJoin("c.phones", "phones")->addSelect("phones");

				// IDs contacts
				if (is_array($targetContacts) && !empty($targetContacts)) {
						$qb = $qb
							->andWhere($qb->expr()->in("c.id", ":target_contacts"))
							->setParameter("target_contacts", $targetContacts);
				}

				if ($user_id > 0) {
						$qb = $qb->andWhere("owner.id = :user_id")
							->setParameter("user_id", $user_id);
				}

				if ($project_id > 0) {
						$qb = $qb->andWhere("project.id = :project_id")
							->setParameter("project_id", $project_id);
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

						// Дата создания контакта (период создания контакта)
						if (array_key_exists("date_created_period", $options)) {

								/** @var DatePeriod $date_created_period */
								$date_created_period = $options["date_created_period"];

								if (!$date_created_period instanceof DatePeriod) {
										throw new InvalidArgumentException("Параметр date_created_period не является объектом класса DatePeriod");
								}

								$qb = $qb
									->andWhere($qb
										->expr()
										->between("c.created_at", ":contact_start_created_at", ":contact_end_created_at")
									)->setParameter("contact_start_created_at", $date_created_period->getStartDate())
									->setParameter("contact_end_created_at", $date_created_period->getEndDate());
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

				} else {
						$qb = $qb->orderBy("c.created_at", "DESC");
				}

				$qb = $qb->groupBy("c.id");

				$qb = $qb->select(
					"CONCAT(c.last_name, ' ', c.first_name, ' ', c.middle_name) AS full_name",
					"c.region AS call_zones",
					"GROUP_CONCAT(phones.raw SEPARATOR ', ') AS call_phones",
					"c.notes",
					"c.region",
					"c.city",
					"c.address",
					"' ' AS org_name", // Организация пока под вопросом безопасности
					"DATE_FORMAT(c.created_at, '%d.%m.%Y %H:%i:%s') AS date",
					"' ' AS project_status", // Статус пока под вопросом безопасности
					"CONCAT(owner.first_name, ' ',owner.last_name ) AS employee"
				);
				$qb = $qb->groupBy("c.id");

				return $qb->getQuery()->getArrayResult();
		}
}
