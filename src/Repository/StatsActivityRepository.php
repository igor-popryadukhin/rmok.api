<?php

namespace Src\Repository;

use DatePeriod;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use InvalidArgumentException;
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
     * @param array $params
     *
     * @return array|int|string
     */
    public function fetch(array $params)
    {
        if (!($params["period"] ?? null) instanceof DatePeriod) {
            throw new InvalidArgumentException("Parameter [period] not instance DatePeriod");
        }

        $qb = $this->createQueryBuilder("sa");
        $qb = $qb->leftJoin("sa.user", "sa_user");
        $qb = $qb->leftJoin("sa.group", "sa_group");

        $qb = $qb->select("sa_user.id as user_id");
        $qb = $qb->addSelect("sa_user.first_name");
        $qb = $qb->addSelect("sa_user.last_name");
        $qb = $qb->addSelect("sa.name");
        $qb = $qb->addSelect("SUM(TIMESTAMPDIFF(SECOND, sa.start_action_at, sa.end_action_at)) AS seconds");
        $qb = $qb->addSelect("COUNT(sa.name) AS count_call"); // Количество звонков по каждому типу

        // Фильтрация в разрезе дат
        $qb = $qb
            ->andWhere($qb
                ->expr()
                ->between("sa.start_action_at", ":start_created_at", ":end_created_at")
            )->setParameter("start_created_at", $params["period"]->getStartDate())
            ->setParameter("end_created_at", $params["period"]->getEndDate());

        // Фильтрация по пользователям
        if (count(($params["user_ids"] ?? [])) > 0) {
            $qb = $qb
                ->andWhere($qb->expr()->in("sa.user", ":user_ids"))
                ->setParameter("user_ids", $params["user_ids"]);
        }

        // Фильтрация по группам
        if (count(($params["user_group_ids"] ?? [])) > 0) {
            $qb = $qb
                ->andWhere($qb->expr()->in("sa.group", ":user_group_ids"))
                ->setParameter("user_group_ids", $params["user_group_ids"]);
        }

        // Фильтрация по группам
        if (count(($params["names"] ?? [])) > 0) {
            $qb = $qb
                ->andWhere($qb->expr()->in("sa.name", ":names"))
                ->setParameter("names", array_map(function ($t) {
                    return StatsActivityType::convert($t);
                }, $params["names"]));
        }

        // Фильтрация по проекту
        if (($params["project_id"] ?? 0) > 0) {
            $qb = $qb
                ->andWhere("sa.project = :project_id")
                ->setParameter("project_id", $params["project_id"]);
        }

        $qb = $qb->addGroupBy("sa_user.id");
        $qb = $qb->addGroupBy("sa.name");

        return $qb->getQuery()->getArrayResult();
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
            ->setParameter("type", StatsActivityType::convert(StatsActivityType::HEARS_BEEPS));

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
