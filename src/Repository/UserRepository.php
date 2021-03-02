<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;
use Src\Classes\ObjectResult;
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
		 * @param string $q
		 * @param array $roles
		 * @param int $group_id
		 * @param int $organization_id
		 * @param int $project_id
		 * @param int $offset
		 * @param int $count
		 *
		 * @return ObjectResult { count, items }
		 */
		public function findUsers(
			string $q = "",
			array $roles = [],
			int $group_id = 0,
			int $organization_id = 0,
			int $project_id = 0,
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

				if ($organization_id > 0) {
						$qb = $qb->andWhere("u.organization = :organization_id")
							->setParameter("organization_id", $organization_id);
				}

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

				if (count($roles) > 0) {
						$qb->andWhere("u.role in (:roles)")->setParameter("roles", array_values($roles));
				}

				// Внимание!
				// Выбираем только не заблокированных пользователей
				$qb = $qb->andWhere("u.isLocked = :is_locked")->setParameter("is_locked", false);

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
		 * Поиск пользователей по идентификатору группы
		 *
		 * @param int $group_id
		 * @param string $q
		 * @param int $project_id
		 * @param int $offset
		 * @param int $count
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
     * так же можно указать доп параметры фильрации по таблице пользователей
     * @param int $projectId
     * @param array $params

     *
     * @return ObjectResult { count, items }
     */
    public function findUsersByProject($projectId,$params): ObjectResult
    {

        $qb = $this->createQueryBuilder('u');

        $qb->leftJoin("u.projects", "projects");
        $qb->andWhere("projects.id = :project_id")->setParameter("project_id", $projectId);


        if($params){
            foreach ($params as $key=>$value){
                $qb->andWhere("u.".$key." = :".$key)->setParameter($key, $value);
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
