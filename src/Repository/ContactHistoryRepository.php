<?php

namespace Src\Repository;

use DatePeriod;
use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\Persistence\ManagerRegistry;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Src\Classes\DateRange;
use Src\Classes\ObjectResult;
use Src\DBAL\ContactHistoryType;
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
		private LoggerInterface $logger;

		public function __construct(ManagerRegistry $registry, LoggerInterface $logger)
		{
				parent::__construct($registry, ContactHistory::class);
				$this->logger = $logger;
		}

		/**
		 * @param int $contact_id
		 * @param string $type
		 * @param int $offset
		 * @param int $count
		 *
		 * @return ObjectResult
		 */
		public function findByContactId(int $contact_id, $type = null, int $offset = 0, int $count = 100): ObjectResult
		{
				$qb = $this->createQueryBuilder("ch");
				$qb = $qb->leftJoin("ch.contact", "contact")->addSelect("contact");

				$qb->andWhere("ch.contact = :contact_id")
					->setParameter("contact_id", $contact_id);

				if ($type) {
						$qb->andWhere("ch.type = :type")->setParameter("type", $type);
				}

				try {
						$lastQueryCount = $qb
							->select("count(ch)")
							->getQuery()
							->enableResultCache(3600)
							->getSingleScalarResult();
				} catch (NoResultException $e) {
						$this->lastQueryCount = 0;
				} catch (NonUniqueResultException $e) {
						$lastQueryCount = 0;
				}

				$qb = $qb->addOrderBy("ch.created_at", "DESC");
				$qb = $qb->setFirstResult($offset);
				$qb = $qb->setMaxResults($count);

				return new ObjectResult(
					$lastQueryCount,
					$qb->select("ch")
					->getQuery()
					->getResult());
		}

		/**
		 * Поиск последних совершённых звонков в разрезе дат
		 *
		 *    Фактически в базу данных выполняется 2 запроса
		 *  - Для получения количества
		 *  - Для получения значений
		 *
		 * <code>
		 *
		 *  period              => Период времени за который будут выбраны данные.
		 *  group_id            => Идентификатор группы.
		 *  owner_id            => Идентификатор владелец истории.
		 *  status_id           => Идентификатор владелец истории.
		 *  order_by            => Поля, по которым будет осуществляться сортировка.
		 *  contact_created_at  => Период времени.
		 *  offset              => Смещение относительно первого найденного элемента для выборки определенного подмножества.
		 *  count               => Количество возвращаемых элементов.
		 *
		 * </code>
		 *
		 * @param array $params параметры запроса.
		 *
		 * @return ObjectResult                       Результат массив из двух ключей count - количество записей, items -
		 *                                            результат выборки.
		 */
		public function findLastCallByDateRange(array $params = []): ObjectResult
		{
				$owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
				$group_id = key_exists("group_id", $params) ? (int)$params["group_id"] : 0;
				$status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
				$contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;
				$period = key_exists("period", $params) ? $params["period"] : null;
				$order_by = key_exists("order_by", $params) ? (array)$params["order_by"] : [];
				$offset = key_exists("offset", $params) ? (int)$params["offset"] : 0;
				$count = key_exists("count", $params) ? (int)$params["count"] : 0;

				$qbMain = $this->createQueryBuilder("ch");
				$qbMain = $qbMain->leftJoin("ch.contact", "contact");

				// Под запрос для выборки последних записей истории
				// Группируется по контакту
				// Условие выборки в рамках диапазона дат
				$qbCh2 = $this->createQueryBuilder("ch2");
				$qbCh2 = $qbCh2->select("MAX(ch2.id)");
				$qbCh2 = $qbCh2->leftJoin("ch2.owner", "owner");
				$qbCh2 = $qbCh2->addGroupBy("ch2.contact");
				$qbCh2 = $qbCh2->andWhere("ch2.type = :type");
				$qbCh2 = $qbCh2
					->andWhere($qbCh2
						->expr()
						->between("ch2.created_at", ":start_created_at", ":end_created_at")
					);

				if ($owner_id > 0) {
						$qbCh2 = $qbCh2->andWhere("ch2.owner = :owner_id");
				}

				if ($group_id > 0) {
						$qbCh2 = $qbCh2->andWhere("owner.group = :group_id");
				}

				if ($status_id > 0) {
						$qbMain = $qbMain->andWhere("contact.last_status = :status_id");
				}

				if ($contact_created_at instanceof DatePeriod) {
						$qbCh2 = $qbCh2->leftJoin("ch2.contact", "contact2");
						$qbCh2 = $qbCh2
							->andWhere($qbCh2
								->expr()
								->between("contact2.created_at", ":contact_start_created_at", ":contact_end_created_at")
							);
				}

				// Основной запроса
				$qbMain = $qbMain->andWhere($qbMain->expr()->in("ch.id", $qbCh2->getQuery()->getDQL()));

				$qbMain = $qbMain->setParameter("type", ContactHistoryType::convert(ContactHistoryType::CALL));

				if ($period instanceof DatePeriod) {
						$qbMain = $qbMain->setParameter("start_created_at", $period->getStartDate());
						$qbMain = $qbMain->setParameter("end_created_at", $period->getEndDate());
				}

				// По дате создания контакта
				if ($contact_created_at instanceof DatePeriod) {
						$qbMain = $qbMain->setParameter("contact_start_created_at", $contact_created_at->getStartDate());
						$qbMain = $qbMain->setParameter("contact_end_created_at", $contact_created_at->getEndDate());
				}

				if ($owner_id > 0) {
						$qbMain = $qbMain->setParameter("owner_id", $owner_id);
				}

				if ($group_id > 0) {
						$qbMain = $qbMain->setParameter("group_id", $group_id);
				}

				if ($status_id > 0) {
						$qbMain = $qbMain->setParameter("status_id", $status_id);
				}

				// Не берём во внимание записи с неопределённым статусом.
				$qbMain = $qbMain->andWhere($qbMain->expr()->isNotNull("ch.status_result"));

				try {
						$lastQueryCount = (int)$qbMain
							->select($qbMain->expr()->countDistinct("ch.id"))
							->getQuery()
							->enableResultCache(3600)
							->getSingleScalarResult();
				} catch (NoResultException | NonUniqueResultException $e) {
						$lastQueryCount = 0;
				}

				foreach ($order_by as $field => $order) {
						$qbMain = $qbMain->addOrderBy($field, strtoupper($order));
				}

				$qbMain = $qbMain->setFirstResult($offset);
				$qbMain = $qbMain->setMaxResults($count);

				return new ObjectResult($lastQueryCount, $qbMain->select("ch")
					->getQuery()
					->getResult());
		}

		/**
		 * Поиск всех совершённых звонков в разрезе дат
		 *
		 *    Фактически в базу данных выполняется 2 запроса
		 *  - Для получения количества
		 *  - Для получения значений
		 *
		 * <code>
		 *
		 *  period              => Период времени за который будут выбраны данные.
		 *  group_id            => Идентификатор группы.
		 *  owner_id            => Идентификатор владелец истории.
		 *  status_id           => Идентификатор владелец истории.
		 *  order_by            => Поля, по которым будет осуществляться сортировка.
		 *  contact_created_at  => Период времени.
		 *  offset              => Смещение относительно первого найденного элемента для выборки определенного подмножества.
		 *  count               => Количество возвращаемых элементов.
		 *
		 * </code>
		 *
		 * @param array $params
		 *
		 * @return ObjectResult                            Результат массив из двух ключей count - количество записей, items -
		 *                                          результат выборки.
		 */
		public function findAllCallByDateRange(array $params = []): ObjectResult
		{
				$owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
				$group_id = key_exists("group_id", $params) ? (int)$params["group_id"] : 0;
				$status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
				$contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;
				$period = key_exists("period", $params) ? $params["period"] : null;
				$order_by = key_exists("order_by", $params) ? (array)$params["order_by"] : [];
				$offset = key_exists("offset", $params) ? (int)$params["offset"] : 0;
				$count = key_exists("count", $params) ? (int)$params["count"] : 0;

				$qbMain = $this->createQueryBuilder("ch");
				$qbMain = $qbMain->leftJoin("ch.contact", "contact");
				$qbMain = $qbMain->leftJoin("ch.owner", "owner")->addSelect("owner");

				if ($group_id > 0) {
						$qbMain = $qbMain->andWhere("owner.group = :group_id");
						$qbMain = $qbMain->setParameter("group_id", $group_id);
				}

				if ($owner_id > 0) {
						$qbMain = $qbMain->andWhere("owner.id = :owner_id");
						$qbMain = $qbMain->setParameter("owner_id", $owner_id);
				}

				if ($status_id > 0) {
						$qbMain = $qbMain->andWhere("ch.status = :status_id");
						$qbMain = $qbMain->setParameter("status_id", $status_id);
				}

				// Основной запроса
				$qbMain = $qbMain
					->andWhere("ch.type = :type")
					->setParameter("type", ContactHistoryType::convert(ContactHistoryType::CALL));

				if ($period instanceof DatePeriod) {
						$qbMain = $qbMain->andWhere($qbMain
							->expr()
							->between("ch.created_at", ":start_created_at", ":end_created_at"))
							->setParameter("start_created_at", $period->getStartDate())
							->setParameter("end_created_at", $period->getEndDate());
				}

				// Когда контакт был создан
				if ($contact_created_at instanceof DatePeriod) {
						$qbMain = $qbMain->andWhere($qbMain
							->expr()
							->between("contact.created_at", ":start_contact_created_at", ":end_contact_created_at"))
							->setParameter("start_contact_created_at", $contact_created_at->getStartDate())
							->setParameter("end_contact_created_at", $contact_created_at->getEndDate());
				}

				// Не берём во внимание записи с неопределённым статусом.
				$qbMain = $qbMain->andWhere($qbMain->expr()->isNotNull("ch.status_result"));

				try {
						$lastQueryCount = (int)$qbMain
							->select("count(ch)")
							->getQuery()
							->enableResultCache(3600)
							->getSingleScalarResult();
				} catch (NoResultException | NonUniqueResultException $e) {
						$lastQueryCount = 0;
				}

				foreach ($order_by as $field => $order) {
						$qbMain = $qbMain->addOrderBy($field, strtoupper($order));
				}

				$qbMain = $qbMain->setFirstResult($offset);
				$qbMain = $qbMain->setMaxResults($count);

				return new ObjectResult($lastQueryCount, $qbMain->select("ch")
					->getQuery()
					->getResult());
		}


		/**
		 * Количество вызовов в разрезе дат
		 *
		 * @param array $params
		 *
		 * @return int                                Возвращает количество совершённых звонков
		 */
		public function totalCalls(array $params = []): int
		{
				$owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
				$group_id = key_exists("group_id", $params) ? (int)$params["group_id"] : 0;
				$status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
				$contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;
				$period = key_exists("period", $params) ? $params["period"] : null;

				$qb = $this->createQueryBuilder("ch")
					->select("count(ch)");

				if ($contact_created_at instanceof DatePeriod) {

						$qb = $qb->leftJoin("ch.contact", "contact");
						$qb = $qb
							->andWhere($qb
								->expr()
								->between("contact.created_at", ":contact_start_created_at", ":contact_end_created_at")
							);

						$qb = $qb->setParameter("contact_start_created_at", $contact_created_at->getStartDate());
						$qb = $qb->setParameter("contact_end_created_at", $contact_created_at->getEndDate());
				}

				// В рамках временного интервала
				if ($period instanceof DatePeriod) {
						$qb = $qb->andWhere($qb
							->expr()
							->between("ch.created_at", ":start_created_at", ":end_created_at"));

						$qb = $qb->setParameter("start_created_at", $period->getStartDate());
						$qb = $qb->setParameter("end_created_at", $period->getEndDate());
				}

				$qb = $qb->andWhere("ch.type = :type")
					->setParameter("type", ContactHistoryType::convert(ContactHistoryType::CALL));

				if ($owner_id > 0) {
						$qb = $qb->andWhere("ch.owner = :owner_id");
						$qb = $qb->setParameter("owner_id", $owner_id);
				}

				if ($group_id > 0) {
						$qb = $qb->leftJoin("ch.owner", "owner");
						$qb = $qb->andWhere("owner.group = :group_id");
						$qb = $qb->setParameter("group_id", $group_id);
				}

				if ($status_id > 0) {
						$qb = $qb->leftJoin("ch.contact", "contact");
						$qb = $qb->andWhere("contact.last_status = :status_id");
						$qb = $qb->setParameter("status_id", $status_id);
				}

				$qb = $qb->andWhere($qb->expr()->isNotNull("ch.status_result"));

				try {
						return (int)$qb
							->select($qb->expr()->countDistinct("ch"))
							->getQuery()
							->setLifetime(3600)
							->getSingleScalarResult();
				} catch (NoResultException | NonUniqueResultException $e) {
						$this->logger->critical("При запросе количества звонков возникло исключение!", [
							"code" => $e->getCode(),
							"message" => $e->getMessage(),
							"line" => $e->getLine(),
							"file" => $e->getFile(),
						]);
						return 0;
				}
		}

		/**
		 * Получить количество клиентов
		 *
		 * @param array $params
		 *
		 * @return int                                Возвращает количество совершённых звонков
		 */
		public function totalClients(array $params = []): int
		{
				$owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
				$group_id = key_exists("group_id", $params) ? (int)$params["group_id"] : 0;
				$status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
				$contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;
				$period = key_exists("period", $params) ? $params["period"] : null;

				$qbMain = $this->createQueryBuilder("ch")
					->select("COUNT(DISTINCT ch.contact)");

				// Под запрос для выборки последних записей истории
				// Группируется по контакту
				// Условие выборки в рамках диапазона дат
				$qbSubSelect = $this->createQueryBuilder("ch2");
				$qbSubSelect = $qbSubSelect->leftJoin("ch2.contact", "contact2");
				$qbSubSelect = $qbSubSelect->select("MAX(ch2.id)");
				$qbSubSelect = $qbSubSelect->addGroupBy("ch2.contact");
				$qbSubSelect = $qbSubSelect->andWhere("ch2.type = :type");
				$qbSubSelect = $qbSubSelect->andWhere(
					$qbSubSelect
						->expr()
						->between("ch2.created_at", ":start_created_at", ":end_created_at")
				);

				if ($owner_id > 0) {
						$qbSubSelect = $qbSubSelect->andWhere("ch2.owner = :owner_id");
				}

				if ($group_id > 0) {
						$qbSubSelect = $qbSubSelect->leftJoin("ch2.owner", "owner");
						$qbSubSelect = $qbSubSelect->andWhere("owner.group = :group_id");
				}

				if ($status_id > 0) {
						$qbSubSelect = $qbSubSelect->leftJoin("ch2.contact", "contact");
						$qbSubSelect = $qbSubSelect->andWhere("contact.last_status = :status_id");
				}

				if ($contact_created_at instanceof DatePeriod) {
						$qbSubSelect = $qbSubSelect
							->andWhere($qbSubSelect
								->expr()
								->between("contact2.created_at", ":contact_start_created_at", ":contact_end_created_at")
							);
				}

				// В рамках временного интервала
				$qbMain = $qbMain
					->where($qbMain->expr()->in("ch.id", $qbSubSelect->getDQL()))
					->setParameters([
						"type" => ContactHistoryType::convert(ContactHistoryType::CALL),
					]);

				if ($period instanceof DatePeriod) {
						$qbMain = $qbMain->setParameter("start_created_at", $period->getStartDate());
						$qbMain = $qbMain->setParameter("end_created_at", $period->getEndDate());
				}

				if ($contact_created_at instanceof DatePeriod) {
						$qbMain = $qbMain->setParameter("contact_start_created_at", $contact_created_at->getStartDate());
						$qbMain = $qbMain->setParameter("contact_end_created_at", $contact_created_at->getEndDate());
				}

				/**
				 * Устанавливаю параметры для основного и вложенного запроса.
				 */

				if ($owner_id > 0) {
						$qbMain = $qbMain->setParameter("owner_id", $owner_id);
				}

				if ($group_id > 0) {
						$qbMain = $qbMain->setParameter("group_id", $group_id);
				}

				if ($status_id > 0) {
						$qbMain = $qbMain->setParameter("status_id", $status_id);
				}

				// Не берём во внимание записи с неопределённым статусом.
				$qbMain = $qbMain->andWhere($qbMain->expr()->isNotNull("ch.status_result"));

				try {
						return (int)$qbMain
							->select("count(ch)")
							->getQuery()
							->enableResultCache(60)
							->getSingleScalarResult();
				} catch (NoResultException | NonUniqueResultException $e) {
						$this->logger->critical("При запросе количества клиентов возникло исключение!", [
							"code" => $e->getCode(),
							"message" => $e->getMessage(),
							"line" => $e->getLine(),
							"file" => $e->getFile(),
						]);
						return 0;
				}
		}

		/**
		 * @param array $params
		 *
		 * @return array|int|string
		 */
		public function pieCalls(array $params = [])
		{
				$owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
				$group_id = key_exists("group_id", $params) ? (int)$params["group_id"] : 0;
				$status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
				$contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;
				$period = key_exists("period", $params) ? $params["period"] : null;

				$qb = $this->createQueryBuilder("ch");
				$qb = $qb->select("ch.status_result, ch.status_color, COUNT(ch.status_result) as count");
				$qb = $qb->leftJoin("ch.contact", "contact");
				$qb = $qb->leftJoin("ch.status", "status")->addSelect("status.id as status_id");

				if ($contact_created_at instanceof DatePeriod) {
						$qb = $qb
							->andWhere($qb
								->expr()
								->between("contact.created_at", ":contact_start_created_at", ":contact_end_created_at")
							);

						$qb = $qb->setParameter("contact_start_created_at", $contact_created_at->getStartDate());
						$qb = $qb->setParameter("contact_end_created_at", $contact_created_at->getEndDate());
				}

				// Выборка в интервале
				if ($period instanceof DatePeriod) {
						$qb = $qb->andWhere($qb->expr()->between("ch.created_at", ":start_created_at", ":end_created_at"));
						$qb = $qb->setParameter("start_created_at", $period->getStartDate());
						$qb = $qb->setParameter("end_created_at", $period->getEndDate());
				}

				if ($group_id > 0) {
						$qb = $qb->leftJoin("ch.owner", "owner");
						$qb = $qb->andWhere("owner.group = :group_id");
						$qb = $qb->setParameter("group_id", $group_id);
				}

				if ($owner_id > 0) {
						$qb = $qb->andWhere("ch.owner = :owner_id");
						$qb = $qb->setParameter("owner_id", $owner_id);
				}

				if ($status_id > 0) {
						$qb = $qb->andWhere("contact.last_status = :status_id");
						$qb = $qb->setParameter("status_id", $status_id);
				}

				$qb = $qb->andWhere($qb->expr()->isNotNull("ch.status_result"));
				// $qb = $qb->andWhere("ch.status = contact.last_status");

				$qb = $qb->addOrderBy("ch.status_color", "ASC");

				$qb = $qb->addGroupBy("status.id");
				$qb = $qb->addGroupBy("ch.status_result");
				$qb = $qb->addGroupBy("ch.status_color");

				$query = $qb->getQuery()->setLifetime(3600);

				return $query->getArrayResult();
		}

		/**
		 * Извлекает одну последнюю запись используя значение target (номер телефона, email, и.т.д.)
		 *
		 * @param string $target
		 *
		 * @return int|mixed|string|null
		 * @throws NonUniqueResultException
		 */
		public function findOneByTargetLast(string $target)
		{
				// Вложенный запрос
				$subQB = $this->createQueryBuilder("ch_sub");
				$subQB = $subQB->select("MAX(ch_sub.id)");
				$subQB = $subQB->andWhere("ch_sub.target = :target");

				// Основной запрос
				$mainQB = $this->createQueryBuilder("ch");
				$mainQB = $mainQB
					->andWhere($mainQB
						->expr()
						->eq("ch.id", sprintf("(%s)", $subQB->getQuery()->getDQL())));

				$mainQB = $mainQB->setParameter("target", $target);

				return $mainQB
					->setMaxResults(1)
					->getQuery()
					->getOneOrNullResult();
		}

		/**
		 * Отчет по количеству вызовов
		 *
		 * @param array     $target_users  Идентификаторы пользователей для выражения <code>IN (1,2,3,4,...)</code>
		 * @param array     $target_groups Идентификаторы групп пользователей для выражения <code>IN (1,2,3,4,...)</code>
		 * @param DateRange $dateRange
		 *
		 * @return array|int|string
		 */
		public function callCount(
			array $target_users = [],
			array $target_groups = [],
			?DateRange $dateRange = null
		)
		{
				// Искусственное ограничение
				if (count($target_users) > 1000) {
						throw new InvalidArgumentException("Maximum number of items in \"target_users\" = 1000");
				}

				// Искусственное ограничение
				if (count($target_groups) > 10) {
						throw new InvalidArgumentException("Maximum number of items in \"target_users\" = 1000");
				}

				$qbMain = $this->createQueryBuilder("ch")
					->leftJoin("ch.owner", "owner")
					// Группирую по пользователям
					->addGroupBy("owner.id")
					// select очистит предыдущий
					->select("owner.id")
					->addSelect("owner.first_name")
					->addSelect("owner.last_name")
					->addSelect("owner.middle_name")
					->addSelect("owner.userpic")
					->addSelect("count(ch) as total");


				if (count($target_users) > 0) {
						$qbMain = $qbMain
							->andWhere($qbMain
								->expr()
								->in("ch.owner", ":target_users"))
							->setParameter("target_users", $target_users);
				}

				// Группы
				if (count($target_groups) > 0) {
						$qbMain = $qbMain
							->andWhere($qbMain
								->expr()
								->in("owner.group", ":target_groups"))
							->setParameter("target_groups", $target_groups);
				}

				// Период времени, за который требуется выбрать данные
				if ($dateRange instanceof DateRange) {
						$qbMain = $qbMain
							->andWhere($qbMain
								->expr()
								->between("ch.created_at", ":start_created_at", ":end_created_at"))
							->setParameter("start_created_at", $dateRange->getStart())
							->setParameter("end_created_at", $dateRange->getEnd());
				}

				if (count($target_users) === 0 and count($target_groups) === 0 and $dateRange === null) {
						$qbMain = $qbMain->setMaxResults(10);
				}

				return $qbMain
					->orderBy("total", "DESC") // Сортирую от большего к меньшему
					->getQuery()
					->enableResultCache(60)
					->getResult(AbstractQuery::HYDRATE_ARRAY);
		}

		/**
		 * @return int
		 */
		public function getLastQueryCount(): int
		{
				return $this->lastQueryCount;
		}
}
