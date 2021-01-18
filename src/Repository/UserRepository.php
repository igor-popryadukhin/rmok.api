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
		private int $lastQueryCount = 0;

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

<<<<<<< HEAD
        if (count($roles) > 0) {
			$qb->andWhere("u.role in (:roles)")->setParameter("roles", array_values($roles));
        }

        try {
            $this->lastQueryCount = $qb
                ->select("count(u)")
                ->getQuery()
                ->enableResultCache(3600)
                ->getSingleScalarResult();
        } catch (NoResultException $e) {
            $this->lastQueryCount = 0;
        } catch (NonUniqueResultException $e) {
            $this->lastQueryCount = 0;
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        $qb = $qb->addOrderBy("u.organization", "ASC");
        $qb = $qb->addOrderBy("u.group", "ASC");

        return $qb->select("u")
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


    /**
     * Возвращает список Пользователей, состоящих в проекте.
     * так же можно указать доп параметры фильрации по таблице пользователей
     * @param int $projectId
     * @param array $params

     * @return int|mixed|string
     */
    public function findUsersByProject($projectId,$params)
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
            $this->lastQueryCount = $qb
                ->select("count(u)")
                ->getQuery()
                ->enableResultCache(3600)
                ->getSingleScalarResult();
        } catch (NoResultException $e) {
            $this->lastQueryCount = 0;
        } catch (NonUniqueResultException $e) {
            $this->lastQueryCount = 0;
        }



        return $qb->select("u")
            ->getQuery()
            ->getResult();
    }
=======
		/**
		 * @return int
		 */
		public function getLastQueryCount(): int
		{
				return $this->lastQueryCount;
		}
>>>>>>> develop
}
