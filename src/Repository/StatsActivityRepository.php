<?php

namespace Src\Repository;

use Src\Entity\StatsActivity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method StatsActivity|null find($id, $lockMode = null, $lockVersion = null)
 * @method StatsActivity|null findOneBy(array $criteria, array $orderBy = null)
 * @method StatsActivity[]    findAll()
 * @method StatsActivity[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class StatsActivityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StatsActivity::class);
    }


		/**
		 * @param $value
		 *
		 * @return array|int|string
		 */
		public function get()
    {
        $qb = $this->createQueryBuilder("sa");
				$qb = $qb->leftJoin("sa.user", "user");

				$qb = $qb->select("user.id as user_id");
				$qb = $qb->addSelect("user.first_name");
				$qb = $qb->addSelect("user.last_name");
				$qb = $qb->addSelect("sa.type");
				$qb = $qb->addSelect("SUM(TIMESTAMPDIFF(SECOND, sa.start_action_at, sa.end_action_at)) AS seconds");

				$qb = $qb->addGroupBy("user");
				$qb = $qb->addGroupBy("sa.type");

				return $qb->getQuery()
					->setLifetime(500) // Кэш
					->getArrayResult();
    }


    /*
    public function findOneBySomeField($value): ?StatsActivity
    {
        return $this->createQueryBuilder("s")
            ->andWhere("s.exampleField = :val")
            ->setParameter("val", $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
