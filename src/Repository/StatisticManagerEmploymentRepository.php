<?php

namespace App\Repository;

use App\Entity\StatisticManagerEmployment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method StatisticManagerEmployment|null find($id, $lockMode = null, $lockVersion = null)
 * @method StatisticManagerEmployment|null findOneBy(array $criteria, array $orderBy = null)
 * @method StatisticManagerEmployment[]    findAll()
 * @method StatisticManagerEmployment[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class StatisticManagerEmploymentRepository extends ServiceEntityRepository
{
    /**
     * StatisticManagerEmploymentRepository constructor.
     *
     * @param ManagerRegistry $registry
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StatisticManagerEmployment::class);
    }


    /**
     * Найти статистические данные за выбранный период
     *
     * @param \DatePeriod $period
     * @param int         $project_id
     *
     * @return array|int|string
     */
    public function fetch(
        \DatePeriod $period,
        int         $project_id = 0
    )
    {
        $qb = $this->createQueryBuilder("sme");
        $qb = $qb->leftJoin("sme.user", "sme_user");
        $qb = $qb->leftJoin("sme.type", "sme_type");

        $qb = $qb->select("sme_user.id as user_id");
        $qb = $qb->addSelect("sme_user.uuid as user_uuid");
        $qb = $qb->addSelect("sme_user.first_name as user_first_name");
        $qb = $qb->addSelect("sme_user.last_name as user_last_name");
        $qb = $qb->addSelect("sme_user.middle_name as user_middle_name");
        $qb = $qb->addSelect("sme_type.name as type_name");
        $qb = $qb->addSelect("sme_type.color as type_color");
        $qb = $qb->addSelect("SUM(sme.seconds) AS seconds");

        // Фильтрация в разрезе дат
        $qb = $qb
            ->andWhere($qb
                ->expr()
                ->between("sme.created_at", ":start_created_at", ":end_created_at")
            )->setParameter("start_created_at", $period->getStartDate())
            ->setParameter("end_created_at", $period->getEndDate());


        // Фильтрация по проекту
        if ($project_id > 0) {
            $qb = $qb
                ->andWhere("sme.project = :project_id")
                ->setParameter("project_id",$project_id);
        }

        $qb = $qb->addGroupBy("sme_user.id");
        $qb = $qb->addGroupBy("sme_type.id");

        $qb = $qb->addOrderBy("sme_type.order", "ASC");

        return $qb->getQuery()->getArrayResult();
    }
}
