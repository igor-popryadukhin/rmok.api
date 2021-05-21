<?php

namespace Src\Repository;

use DatePeriod;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Src\DBAL\StatsActivityType;
use Src\Entity\StatsActivity;

/**
 * @method StatsActivity|null find($id, $lockMode = null, $lockVersion = null)
 * @method StatsActivity|null findOneBy(array $criteria, array $orderBy = null)
 * @method StatsActivity[]    findAll()
 * @method StatsActivity[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class StatsActivityRepository extends ServiceEntityRepository
{
    /**
     * StatsActivityRepository constructor.
     *
     * @param ManagerRegistry $registry
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StatsActivity::class);
    }


    /**
     * Найти статистические данные за выбранный период
     *
     * @param DatePeriod $datePeriod   Период времени за который данные будут найдены.
     * @param array      $targetUsers  Целевые пользователи по которым будет показан результат (массив идентификаторов).
     * @param array      $targetGroups Целевые группы по которым будет показан результат (массив идентификаторов).
     * @param array      $types        Типы действий (массив типов).
     *
     * @param bool $withUnauthorizedBreaks
     * @param int $unauthorizedBreaksPossibleSeconds
     * @return array|int|string
     */
    public function getByDatePeriod(
        DatePeriod $datePeriod,
        array $targetUsers = [],
        array $targetGroups = [],
        array $types = [],
        int $project_id = 0
    )
    {
        $qb = $this->createQueryBuilder("sa");
        $qb = $qb->leftJoin("sa.user", "user");

        $qb = $qb->select("user.id as user_id");
        $qb = $qb->addSelect("user.first_name");
        $qb = $qb->addSelect("user.last_name");
        $qb = $qb->addSelect("sa.type");
        $qb = $qb->addSelect("SUM(TIMESTAMPDIFF(SECOND, sa.start_action_at, sa.end_action_at)) AS seconds");


        // Количество звонков по каждому типу
        $qb = $qb->addSelect("COUNT(sa.type) AS count_call");

        // Фильтрация в разрезе дат
        $qb = $qb
            ->andWhere($qb
                ->expr()
                ->between("sa.start_action_at", ":contact_start_created_at", ":contact_end_created_at")
            )->setParameter("contact_start_created_at", $datePeriod->getStartDate())
            ->setParameter("contact_end_created_at", $datePeriod->getEndDate());

        // Фильтрация по пользователям
        if (count($targetUsers) > 0) {
            $qb = $qb
                ->andWhere($qb->expr()->in("sa.user", ":target_users"))
                ->setParameter("target_users", $targetUsers);
        }

        // Фильтрация по группам
        if (count($targetGroups) > 0) {
            $qb = $qb
                ->andWhere($qb->expr()->in("sa.group", ":target_groups"))
                ->setParameter("target_groups", $targetGroups);
        }

        // Фильтрация по группам
        if (count($types) > 0) {
            $qb = $qb
                ->andWhere($qb->expr()->in("sa.type", ":types"))
                ->setParameter("types", array_map(function ($t) {
                    return StatsActivityType::convert($t);
                }, $types));
        }

        // Фильтрация по проекту
        if ($project_id != 0) {
            $qb = $qb
                ->andWhere("sa.project=:project_id")
                ->setParameter("project_id", $project_id);
        }

        $qb = $qb->addGroupBy("user.id");
        $qb = $qb->addGroupBy("sa.type");

        return $qb->getQuery()
            ->setLifetime(86400) // Кэш часа
            ->getArrayResult();
    }

    /**
     * Рассчитывает несанкционированные перерывы по дням
     *
     * @param DatePeriod $datePeriod   Период времени за который данные будут найдены.
     * @param array      $targetUsers  Целевые пользователи по которым будет показан результат (массив идентификаторов).
     * @param array      $targetGroups Целевые группы по которым будет показан результат (массив идентификаторов).
     * @param array      $types        Типы действий (массив типов).
     *
     * @param bool $withUnauthorizedBreaks
     * @param int $unauthorizedBreaksPossibleSeconds
     * @return array|int|string
     */
    public function getUnauthorizedByDatePeriod(
        DatePeriod $datePeriod,
        array $targetUsers = [],
        array $targetGroups = [],
        array $types = [],
        int $project_id = 0,
        int $unauthorizedBreaksPossibleSeconds = 180,
        int $dayChangeSeconds = 28800
    )
    {
        $qb = $this->createQueryBuilder("sa");
        $qb = $qb->leftJoin("sa.user", "user");

        $qb = $qb->select("user.id as user_id");
        $qb = $qb->addSelect("DATE_FORMAT(sa.end_action_at, '%Y-%m-%d') AS day");


        $qb = $qb->addSelect(
            "SUM(
              IF(
                (IFNULL(sa.previous_diff,0) > :day_seconds OR IFNULL(sa.previous_diff,0) < :possible_seconds),
                0,
                IFNULL(sa.previous_diff,0) - :possible_seconds
              )
            ) - :hour AS unauthorized_seconds")
        ->setParameter("day_seconds", $dayChangeSeconds)
        ->setParameter("hour", 3600)
        ->setParameter("possible_seconds", $unauthorizedBreaksPossibleSeconds);



        // Фильтрация в разрезе дат
        $qb = $qb
            ->andWhere($qb
                ->expr()
                ->between("sa.start_action_at", ":contact_start_created_at", ":contact_end_created_at")
            )->setParameter("contact_start_created_at", $datePeriod->getStartDate())
            ->setParameter("contact_end_created_at", $datePeriod->getEndDate());

        // Фильтрация по пользователям
        if (count($targetUsers) > 0) {
            $qb = $qb
                ->andWhere($qb->expr()->in("sa.user", ":target_users"))
                ->setParameter("target_users", $targetUsers);
        }

        // Фильтрация по группам
        if (count($targetGroups) > 0) {
            $qb = $qb
                ->andWhere($qb->expr()->in("sa.group", ":target_groups"))
                ->setParameter("target_groups", $targetGroups);
        }


        // Фильтрация по проекту
        if ($project_id != 0) {
            $qb = $qb
                ->andWhere("sa.project=:project_id")
                ->setParameter("project_id", $project_id);
        }

        $qb = $qb
            ->andWhere("sa.type=:type")
            ->setParameter("type", StatsActivityType::convert(StatsActivityType::SPEAKING_TIME));

        $qb = $qb->addGroupBy("user.id");
        $qb = $qb->addGroupBy("day");

        return $qb->getQuery()
            ->setLifetime(86400) // Кэш часа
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
