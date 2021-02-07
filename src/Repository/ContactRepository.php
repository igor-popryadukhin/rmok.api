<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;
use Src\Classes\ObjectResult;
use Src\Entity\Contact;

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
		 * @param int $user_id
		 * @param int $organization_id
		 * @param int $project_id
		 * @param string $q
		 * @param array $dateRange
		 * @param array $orderBy Example $orderBy[] = ["sort" => "created_at", "order" => "DESC"];
		 * @param int $offset
		 * @param int $count
		 *
		 * @return ObjectResult
		 */
		public function findContacts(
			int $user_id = 0,
			int $organization_id = 0,
			int $project_id = 0,
			string $q = "",
			array $dateRange = [],
			array $orderBy = [],
			int $offset = 0,
			int $count = 100
		): ObjectResult
		{
				$qb = $this->createQueryBuilder("c");

				if (!empty($q)) {
						$qb = $qb->orWhere("c.first_name like :first_name")->setParameter("first_name", "%$q%");
						$qb = $qb->orWhere("c.last_name like :last_name")->setParameter("last_name", "%$q%");
						$qb = $qb->orWhere("c.middle_name like :middle_name")->setParameter("middle_name", "%$q%");
						$qb = $qb->orWhere("c.notes like :notes")->setParameter("notes", "%$q%");
				}

				if ($user_id > 0) {
						$qb = $qb->andWhere("c.responsible = :user_id")
							->setParameter("user_id", $user_id);
				}

				if ($organization_id > 0) {
						$qb = $qb->andWhere("c.organization = :organization_id")
							->setParameter("organization_id", $organization_id);
				}

				if ($project_id > 0) {
						$qb = $qb->andWhere("c.project = :project_id")
							->setParameter("project_id", $project_id);
				}

				if (count($dateRange) === 2) {
						$qb = $qb->andWhere("c.created_at >= :from_created_at and c.created_at <= :to_created_at")
							->setParameter("from_created_at", $dateRange[0], Types::DATE_MUTABLE)
							->setParameter("to_created_at", $dateRange[1], Types::DATE_MUTABLE);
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
					->set("c.responsible", $toUserId)
					->where("c.responsible = :user_from_id")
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
