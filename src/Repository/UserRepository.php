<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Tools\Pagination\Paginator;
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
     * Получит список пользователей системы.
     * -------------------------------------
     * <code>
     * [
     *  "q"               => Поиск по тексту (По умолчанию "").
     *  "group_id"        => Идентификатор группы (По умолчанию 0).
     *  "project_id"      => Идентификатор проекта (По умолчанию 0).
     *  "roles"           => Массив идентификаторов ролей (По умолчанию []).
     *  "role_use"        => Назначение роли (По умолчанию []).
     *  "order_by"        => Сортировка.
     *                       u.first_name
     *                       u.last_name
     *                       project.name
     *  "offset"          => Смещение относительно первого найденного элемента.
     *                       для выборки определённых подмножеств (По умолчанию 0).
     *  "count"           => Количество возвращаемых элементов, но не более 1000 (По умолчанию 100).
     *  "hydration_mode"  => Режим гидратации, (По умолчанию HYDRATE_OBJECT).
     *  "calculate_count" => Подсчёт количества на основе параметров WHERE
     *  "lifetime"        => Время жизни кэша второго уровня.
     * ]
     * </code>
     *
     * @param array $params
     *
     * @return ObjectResult { count, items }
     */
    public function findUsers(array $params = []): ObjectResult
    {
        $project_id = key_exists("project_id", $params) ? (int)$params["project_id"] : 0;
        $group_id = key_exists("group_id", $params) ? (int)$params["group_id"] : 0;
        $order_by = key_exists("order_by", $params) ? (array)$params["order_by"] : [];
        $roles = key_exists("roles", $params) ? (array)$params["roles"] : [];
        $role_use = key_exists("role_use", $params) ? (array)$params["role_use"] : [];
        $hydration_mode = key_exists("hydration_mode", $params) ? $params["hydration_mode"] : AbstractQuery::HYDRATE_OBJECT;
        $calculate_count = key_exists("calculate_count", $params) ? $params["calculate_count"] : true;
        $lifetime = key_exists("lifetime", $params) ? $params["lifetime"] : 0;
        $offset = key_exists("offset", $params) ? $params["offset"] : 0;
        $count = key_exists("count", $params) ? $params["count"] : 100;

        // Искусственное ограничение, что бы не лопнуть.
        if ($count > 1000) {
            $count = 1000;
        }

        $qb = $this->createQueryBuilder("u");

        // LEFT JOIN нужен для сортировки.
        if (key_exists("project.name", $order_by)) {
            $qb = $qb->leftJoin("u.project", "project");
        }

        // LEFT JOIN нужен для сортировки.
        if (key_exists("group.name", $order_by)) {
            $qb = $qb->leftJoin("u.group", "group");
        }

        // LEFT JOIN нужен для сортировки.
        if (key_exists("role.name", $order_by)) {
            $qb = $qb->leftJoin("u.role", "role");
        }

        if ($group_id > 0) {
            $qb = $qb->andWhere("u.group = :group_id")
                ->setParameter("group_id", $group_id);
        } elseif ($group_id < 0) {
            $qb = $qb->andWhere("u.group = :group_id")
                ->setParameter("group_id", $group_id);
        }

        if ($project_id > 0) {
            $qb = $qb->leftJoin("u.projects", "projects");
            $qb = $qb->andWhere("projects.id = :project_id")
                ->setParameter("project_id", $project_id);
        }

        // Полнотекстовый поиск.
        if (!empty($params["q"])) {
            $q = $params["q"];
            $qb = $qb
                ->andWhere("MATCH(u.first_name, u.last_name, u.middle_name, u.login) AGAINST(:q IN BOOLEAN MODE) > 1")
                ->setParameter("q", "*$q*");
        }

        // Только роли
        if (count($roles) > 0) {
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

        if ($calculate_count) {
            try {
                $lastQueryCount = $qb
                    ->select("count(u)")
                    ->getQuery()
                    ->enableResultCache(3600)
                    ->getSingleScalarResult();
            } catch (NoResultException | NonUniqueResultException $e) {
                $lastQueryCount = 0;
            }
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        // Кэш второго уровня. (Опционально)
        $qb = $qb->setLifetime($lifetime);

        // Сортировка
        foreach ($order_by as $field => $order) {
            $qb = $qb->addOrderBy($field, $order);
        }

        return new ObjectResult($lastQueryCount, $qb->select("u")
            ->getQuery()
            ->getResult($hydration_mode));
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

    /**
     * Находит сущности по заданному расписанию.<br>
     * По умолчанию вернёт первые 100 записей.
     * ___
     * <code>
     *     // Пример:
     *     $result = $userRepository->findBySchedule([
     *          [ "time" => "07:00", "day" => 1 ],
     *          [ "time" => "07:00", "day" => 2 ],
     *          [ "time" => "07:00", "day" => 3 ],
     *          [ "time" => "07:00", "day" => 4 ],
     *          [ "time" => "07:00", "day" => 5 ],
     *          [ "time" => "07:00", "day" => 6 ],
     *          [ "time" => "07:00", "day" => 7 ],
     *      ]);
     * </code>
     *
     * @param array $schedule
     * @param int   $offset
     * @param int   $count
     *
     * @return Paginator
     */
    public function findBySchedule(array $schedule, int $offset = 0, int $count = 100): Paginator
    {
        $qb = $this->createQueryBuilder("u");
        $qb = $qb->andWhere("JSON_OVERLAPS(u.schedule, :schedule) = 1")
            ->setParameter("schedule", json_encode($schedule))
            ->setFirstResult($offset)
            ->setMaxResults($count);

        return new Paginator($qb->getQuery());
    }

}
