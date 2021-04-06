<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;
use InvalidArgumentException;
use Src\Classes\ObjectResult;
use Src\DBAL\RoleUseType;
use Src\Entity\User;

/**
 * @method User|null find($id, $lockMode = null, $lockVersion = null)
 * @method User|null findOneBy(array $criteria, array $orderBy = null)
 * @method User[]    findAll()
 * @method User[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserRepository extends ServiceEntityRepository
{


		/**
		 * UserRepository constructor.
		 *
		 * @param ManagerRegistry $registry
		 */
		public function __construct(ManagerRegistry $registry)
		{
				parent::__construct($registry, User::class);
		}


		/**
		 * @param string      $q          Строка поискового запроса.
		 * @param int         $group_id   Идентификатор группы.
		 * @param int         $project_id Идентификатор проекта.
		 * @param array       $roles      Массив идентификаторов ролей.
		 * @param string|null $role_use   Тип роли.
		 * @param int         $offset     Смещение относительно первого найденного элемента.
		 * @param int         $count      Количество возвращаемых элементов.
		 *
		 * @return ObjectResult { count, items }
		 */
		public function findUsers(
			string $q = "",
			int $group_id = 0,
			int $project_id = 0,
			array $roles = [],
			?string $role_use = null,
			int $offset = 0,
			int $count = 100
		): ObjectResult
		{
				$qb = $this->createQueryBuilder("u");

				if ($group_id > 0) {
						$qb = $qb->andWhere("u.group = :group_id")
							->setParameter("group_id", $group_id);
				} elseif ($group_id < 0) {
						$qb = $qb->andWhere("u.group = :group_id")
							->setParameter("group_id", $group_id);
				}

				if ($project_id > 0) {
						$qb = $qb->andWhere("u.project = :project_id")
							->setParameter("project_id", $project_id);
				}

				// Поиск с разбиением на слова
				if (strlen($q) > 0) {
						// Разбиение на слова
						// Ищем каждое слово отдельно
						$conditions = [];
						$q_array = preg_split("/\s+/", $q);
						$orX = $qb->expr()->orX();
						foreach ($q_array as $key => $match) {
								$conditions[] = "u.first_name LIKE :q_fn$key";
								$conditions[] = "u.last_name LIKE :q_lm$key";
								$conditions[] = "u.middle_name LIKE :q_mn$key";
						}

						$orX->addMultiple($conditions);

						$qb = $qb->andWhere($orX);

						foreach ($q_array as $key => $match) {
								$qb = $qb->setParameter("q_fn$key", "%$match%");
								$qb = $qb->setParameter("q_lm$key", "%$match%");
								$qb = $qb->setParameter("q_mn$key", "%$match%");
						}
				}

				// Только роли
				if (count($roles)) {
						$qb = $qb->andWhere($qb->expr()->in("u.role", ":roles"))
							->setParameter("roles", $roles);
				}

				// Только роли
				if (is_string($role_use) and !empty($role_use)) {
						if (!in_array($role_use, RoleUseType::toArray())) {
								throw new InvalidArgumentException(sprintf("Invalid argument \"%s\", available arguments [%s]", $role_use, implode(", ", RoleUseType::toArray())));
						}

						$qb = $qb->leftJoin("u.role", "role")
							->andWhere("role.use = :role_use")
							->setParameter("role_use", RoleUseType::convert($role_use));
				}

				try {
						$lastQueryCount = $qb
							->select("count(u)")
							->getQuery()
							->enableResultCache(3600)
							->getSingleScalarResult();
				} catch (NoResultException | NonUniqueResultException $e) {
						$lastQueryCount = 0;
				}

				$qb = $qb->setFirstResult($offset);
				$qb = $qb->setMaxResults($count);

				$qb = $qb->addOrderBy("u.organization", "ASC");
				$qb = $qb->addOrderBy("u.group", "ASC");

				return new ObjectResult($lastQueryCount, $qb->select("u")
					->getQuery()
					->getResult());
		}


		/**
		 * Найти пользователей по их идентификаторам
		 *
		 * @param array $ids Действительные идентификаторы пользователя
		 *
		 * @return ObjectResult
		 */
		public function findUsersByIds(
			array $ids
		)
		{
				$qb = $this->createQueryBuilder("u");

				$qb = $qb->andWhere($qb->expr()->in("u.id", ":ids"))
					->setParameter("ids", $ids);

				$qb = $qb->addOrderBy("u.first_name", "ASC");

				return new ObjectResult(count($qb->getQuery()->getResult()), $qb->getQuery()->getResult());
		}


		/**
		 * Поиск пользователей по идентификатору группы
		 *
		 * @param int    $group_id
		 * @param string $q
		 * @param int    $project_id
		 * @param int    $offset
		 * @param int    $count
		 *
		 * @return ObjectResult
		 */
		public function findUsersByGroupId(
			int $group_id,
			string $q = "",
			int $project_id = 0,
			int $offset = 0,
			int $count = 100
		): ObjectResult
		{
				$qb = $this->createQueryBuilder("u");

				$qb = $qb->where("u.group = :group_id")->setParameter("group_id", $group_id);

				if ($project_id > 0) {
						$qb = $qb->andWhere("u.project = :project_id")
							->setParameter("project_id", $project_id);
				}

				if (!empty($q)) {
						$qb->andWhere(
							"u.first_name like :first_name or u.last_name like :last_name or u.middle_name like :middle_name")
							->setParameter("first_name", "%$q%")
							->setParameter("last_name", "%$q%")
							->setParameter("middle_name", "%$q%");
				}

				try {
						$lastQueryCount = $qb
							->select("count(u)")
							->getQuery()
							->enableResultCache(3600)
							->getSingleScalarResult();
				} catch (NoResultException | NonUniqueResultException $e) {
						$lastQueryCount = 0;
				}

				$qb = $qb->setFirstResult($offset);
				$qb = $qb->setMaxResults($count);

				return new ObjectResult($lastQueryCount, $qb->select("u")
					->getQuery()
					->getResult());
		}


		/**
		 * Возвращает список Пользователей, состоящих в проекте.
		 * так же можно указать доп параметры фильтрации по таблице пользователей
		 *
		 * @param int   $projectId
		 * @param array $params
		 *
		 * @return ObjectResult { count, items }
		 */
		public function findUsersByProject($projectId, $params): ObjectResult
		{

				$qb = $this->createQueryBuilder('u');

				$qb->leftJoin("u.projects", "projects");
				$qb->andWhere("projects.id = :project_id")->setParameter("project_id", $projectId);


				if ($params) {
						foreach ($params as $key => $value) {
								$qb->andWhere("u." . $key . " = :" . $key)->setParameter($key, $value);
						}
				}
				try {
						$lastQueryCount = $qb
							->select("count(u)")
							->getQuery()
							->enableResultCache(3600)
							->getSingleScalarResult();
				} catch (NoResultException | NonUniqueResultException $e) {
						$lastQueryCount = 0;
				}


				return new ObjectResult($lastQueryCount, $qb->select("u")
					->getQuery()
					->getResult());
		}


		/**
		 * Возвращает true если пользователь является членом проекта.
		 *
		 * @param int $user_id    Действительный идентификатор пользователя.
		 * @param int $project_id Действительный идентификатор проекта.
		 *
		 * @return bool
		 */
		public function inProject(int $user_id, int $project_id): bool
		{
				$qb = $this->createQueryBuilder("u");
				$qb = $qb->leftJoin("u.projects", "projects");

				$qb = $qb->andWhere("u.id = :user_id")->setParameter("user_id", $user_id);
				$qb = $qb->andWhere("projects.id = :projects_id")->setParameter("projects_id", $project_id);

				$count = $qb->getQuery()->getScalarResult();

				if ($count > 0) {
						return true;
				}

				return false;
		}

}
