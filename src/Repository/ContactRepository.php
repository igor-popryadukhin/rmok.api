<?php

namespace Src\Repository;

use DatePeriod;
use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Cache;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use Exception;
use InvalidArgumentException;
use Src\DBAL\TaskStateType;
use Src\DTO\ContactRepositoryFindContactsParams;
use Src\Entity as Entity;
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
     * Поиск контактов.
     *
     * @param array $params
     *
     * @return Paginator
     */
    public function findContacts(array $params): Paginator
    {
        $q = (string)($params["q"] ?? "");
        $owner_id = (integer)($params["owner_id"] ?? 0);
        $project_id = (integer)($params["project_id"] ?? 0);
        $group_id = (integer)($params["user_group_id"] ?? 0);
        $status_ids = (array)($params["status_ids"] ?? []);
        $last_call_at = $params["last_call_at"] ?? null;
        $calling = $params["calling"] ?? null;
        $created_at = $params["created_at"] ?? null;
        $task = $params["task"] ?? null;
        $tag_ids = (array)($params["tag_ids"] ?? []);
        $offset = (integer)($params["offset"] ?? 0);
        $count = (integer)($params["count"] ?? 50);
        $order_by = (array)($params["order_by"] ?? []);
        $timezone = (array)($params["timezone"] ?? []);

        $qb = $this->createQueryBuilder("c");

        $qb = $qb->leftJoin("c.owner", "owner");
        $qb = $qb->leftJoin("owner.group", "owner_group");
        $qb = $qb->leftJoin("c.project", "project");
        $qb = $qb->leftJoin("c.last_status", "last_status");
        $qb = $qb->leftJoin("last_status.group", "last_status_group");
        $qb = $qb->leftJoin("c.tasks", "tasks");
        $qb = $qb->leftJoin("c.tags", "tags");

        $qb = $qb->select("NEW Src\DTO\ContactItemDTO(
            c.id,
            c.first_name,
            c.last_name,
            c.middle_name,
            owner.id,
            owner.first_name,
            owner.last_name,
            owner.middle_name,
            project.id,
            project.name,
            last_status.id,
            last_status.name,
            last_status_group.color,
            c.last_call_at,
            c.timezone,
            c.created_at
        )");

        // Для сортировки
        $qb = $qb->addSelect("CONCAT(c.first_name,  ' ', c.last_name, ' ', c.middle_name) as HIDDEN full_name");
        $qb = $qb->addSelect("project.id as HIDDEN project_id");

        // Полнотекстовый поиск.
        if (!empty($q)) {
            $qb = $qb
                ->andWhere("MATCH(c.first_name, c.last_name, c.middle_name) AGAINST(:q IN BOOLEAN MODE) > 1")
                ->setParameter("q", $q);
        }

        // Фильтрация по пользователям.
        if ($owner_id > 0) {
            $qb = $qb
                ->andWhere("c.owner = :owner_id")
                ->setParameter("owner_id", $owner_id);
        }

        // Фильтрация по проектам.
        if ($project_id > 0) {
            $qb = $qb->andWhere("c.project = :project_id")->setParameter("project_id", $project_id);
        }

        // Фильтрация по группам.
        if ($group_id > 0) {
            $qb = $qb
                ->andWhere("owner_group.id = :group_id")
                ->setParameter("group_id", $group_id);
        }

        // Фильтрация по статусам
        if (count($status_ids) > 0) {
            if (in_array(0, $status_ids)) {
                // Удалить элемент с нулевым значением.
                unset($status_ids[array_search(0, $status_ids)]);

                // Если статусы остались, то совмещаем 2 условия
                if (count($status_ids) > 0) {
                    $qb = $qb
                        ->andWhere("(c.last_status IN (:status_ids) OR c.last_status IS NULL)")
                        ->setParameter("status_ids", $status_ids);
                } else {
                    // Выбрать все записи без статуса.
                    $qb = $qb->andWhere($qb->expr()->isNull("c.last_status"));
                }
            } else {
                $qb = $qb
                    ->andWhere($qb->expr()->in("c.last_status", ":status_ids"))
                    ->setParameter("status_ids", $status_ids);
            }
        }

        // Фильтрация по таймзонам
        if (count($timezone) > 0) {
            $qb = $qb
                ->andWhere($qb->expr()->in("c.timezone", ":timezone"))
                ->setParameter("timezone", $timezone);
        }


        // По последнему прозвону
        if ($last_call_at instanceof DatePeriod) {
            $qb->andWhere($qb
                ->expr()
                ->between("c.last_call_at", ":contact_start_last_call_at", ":contact_end_last_call_at")
            )->setParameter("contact_start_last_call_at", $last_call_at->getStartDate())
                ->setParameter("contact_end_last_call_at", $last_call_at->getEndDate());
        }

        // Факт прозвона.
        if (is_bool($calling)) {
            if ($calling) {
                // Опционально выбираем все, у которых нет NULL, принципиально отличается от предыдущего условия
                $qb->andWhere($qb->expr()->isNotNull("c.last_call_at"));
            } else {
                // Если по контакту не было совершено ни одного звонка, в базе данных будет значение NULL
                // Опционально выбираем все, у которых есть NULL
                $qb->andWhere($qb->expr()->isNull("c.last_call_at"));
            }
        }

        if ($created_at instanceof DatePeriod) {
            // Дата создания контакта (период создания контакта)
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("c.created_at", ":contact_start_created_at", ":contact_end_created_at")
                )->setParameter("contact_start_created_at", $created_at->getStartDate())
                ->setParameter("contact_end_created_at", $created_at->getEndDate());
        }

        if (!empty($task)) {

            if ($task == "available") {

                // Выбрать контакты у которых есть задачи
                $qb = $qb
                    ->andWhere("(c.tasks is not empty AND tasks.state = :state)")
                    ->setParameter("state", TaskStateType::convert("pending"));

            } elseif ($task == "unavailable") {

                // Выбрать контакты без открытых задач.
                $qb = $qb
                    ->andWhere("c.tasks_pending_count = 0");

            } elseif ($task == "overdue") {

                // Выбрать контакты с просроченными задачами и статусом pending
                $qb = $qb
                    ->andWhere("(tasks.planned_for < :task_planned_for AND tasks.state = :state)")
                    ->setParameter("task_planned_for", new DateTime())
                    ->setParameter("state", TaskStateType::convert("pending"));

            } elseif ($task == "not_overdue") {

                // Выбрать контакты с не просроченными задачами и статусом pending
                $qb = $qb
                    ->andWhere("(tasks.planned_for > :task_planned_for AND tasks.state = :state)")
                    ->setParameter("task_planned_for", new DateTime())
                    ->setParameter("state", TaskStateType::convert("pending"));
            }
        }

        // Выбрать все контакты, которые содержат указанные теги
        if (count($tag_ids) > 0) {
            if (in_array(0, $tag_ids)) {
                unset($tag_ids[array_search(0, $tag_ids)]);
                if (count($tag_ids) > 0) {
                    $qb = $qb
                        ->andWhere("(c.tags is empty OR tags.id IN (:tag_ids))")
                        ->setParameter("tag_ids", $tag_ids);
                } else {
                    $qb = $qb->andWhere("c.tags is empty");
                }
            } else {
                $qb = $qb
                    ->andWhere($qb->expr()->in("tags.id", ":tag_ids"))
                    ->setParameter("tag_ids", $tag_ids);
            }
        }

        if (count($order_by) > 0) {
            foreach ($order_by as $sort => $order) {
                $qb = $qb->addOrderBy($sort, strtoupper($order));
            }
        } else {
            $qb = $qb->orderBy("c.id", "DESC");
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        $paginator = new Paginator($qb->distinct()->getQuery());
        $paginator->setUseOutputWalkers(false);

        return $paginator;
    }

    /**
     * Возвращает список контактов в соответствии с заданным критерием поиска.
     *
     * @param string $phone
     * @param int    $offset
     * @param int    $count
     *
     * @return Paginator
     */
    public function findByPhoneNumber(string $phone, int $offset = 0, int $count = 100, array $order_by = []): Paginator
    {
        $qb = $this->createQueryBuilder("c")
            ->leftJoin("c.phones", "c_phones")
            ->leftJoin("c.owner", "owner")
            ->leftJoin("c.project", "project")
            ->leftJoin("c.last_status", "last_status")
            ->leftJoin("last_status.group", "last_status_group")

            ->select("NEW Src\DTO\ContactItemDTO(
                c.id,
                c.first_name,
                c.last_name,
                c.middle_name,
                owner.id,
                owner.first_name,
                owner.last_name,
                owner.middle_name,
                project.id,
                project.name,
                last_status.id,
                last_status.name,
                last_status_group.color,
                c.last_call_at,
                c.timezone,
                c.created_at
            )")
            // Дополнительные поля для сортировки
            ->addSelect("CONCAT(c.first_name,  ' ', c.last_name, ' ', c.middle_name) as HIDDEN full_name")
            ->addSelect("project.id as HIDDEN project_id")

            ->andWhere("c_phones.raw like :phone")
            ->setParameter("phone", "%$phone%")
            ->setFirstResult($offset)
            ->setMaxResults($count);

        // Сортировка
        if (count($order_by) > 0) {
            foreach ($order_by as $sort => $order) {
                $qb = $qb->addOrderBy($sort, strtoupper($order));
            }
        } else {
            $qb = $qb->orderBy("c.id", "DESC");
        }

        $paginator = new Paginator($qb->getQuery());
        $paginator->setUseOutputWalkers(false);

        return $paginator;
    }


    /**
     * Изменить ответственного
     *
     * @param int $fromUserId Идентификатор ответственного (пользователя системы) от которого будут переданы контакты.
     * @param int $toUserId   Идентификатор ответственного (пользователя системы) которому будут переданы контакты.
     *
     * @return void
     */
    public function moveContacts(int $fromUserId, int $toUserId)
    {
        $this->createQueryBuilder("c")
            ->update()
            ->set("c.owner", $toUserId)
            ->where("c.owner = :user_from_id")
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

    /**
     * Получаем контакты для экспорта в файл (xlsx, csv)
     *
     * @param ContactRepositoryFindContactsParams $params
     * @deprecated
     * @return array
     */
    public function getContactsToExport(ContactRepositoryFindContactsParams $params)
    {
        $qb = $this->createQueryBuilder("c");

        // Добавить в выборку для того, что бы повысить производительность
        $qb = $qb->leftJoin("c.organization", "organization")->addSelect("organization");
        $qb = $qb->leftJoin("c.project", "project")->addSelect("project");
        $qb = $qb->leftJoin("c.owner", "owner")->addSelect("owner");
        $qb = $qb->leftJoin("c.default_phone", "default_phone")->addSelect("default_phone");
        $qb = $qb->leftJoin("c.phones", "phones")->addSelect("phones");

        if (count($params->ids) > 1) {
            $qb = $qb->andWhere($qb->expr()->in("c.id", ":id"))
                ->setParameter("id", $params->ids);
        } else if (count($params->ids) == 1) {
            $qb = $qb->andWhere("c.id = :id")
                ->setParameter("id", $params->ids[0]);
        }


        if (!empty($params->q)) {
            $qb = $qb->orWhere("c.first_name like :first_name")->setParameter("first_name", "%$params->q%");
            $qb = $qb->orWhere("c.last_name like :last_name")->setParameter("last_name", "%$params->q%");
            $qb = $qb->orWhere("c.middle_name like :middle_name")->setParameter("middle_name", "%$params->q%");
            $qb = $qb->orWhere("c.notes like :notes")->setParameter("notes", "%$params->q%");
        }

        // Фильтрация по пользователям.
        if (count($params->users_ids) > 1) {
            $qb = $qb->andWhere($qb->expr()->in("owner.id", ":user_id"))
                ->setParameter("user_id", $params->users_ids);
        } else if (count($params->users_ids) == 1) {
            $qb = $qb->andWhere("owner.id = :user_id")
                ->setParameter("user_id", $params->users_ids[0]);
        }

        // Фильтрация по проектам.
        if (count($params->project_ids) > 1) {
            $qb = $qb->andWhere($qb->expr()->in("project.id", ":project_id"))
                ->setParameter("project_id", $params->users_ids);
        } else if (count($params->project_ids) == 1) {
            $qb = $qb->andWhere("project.id = :project_id")
                ->setParameter("project_id", $params->project_ids[0]);
        }

        // По последнему прозвону
        if ($params->last_call_at instanceof DatePeriod) {
            $qb->andWhere($qb
                ->expr()
                ->between("c.last_call_at", ":contact_start_last_call_at", ":contact_end_last_call_at")
            )->setParameter("contact_start_last_call_at", $params->last_call_at->getStartDate())
                ->setParameter("contact_end_last_call_at", $params->last_call_at->getEndDate());
        }

        // Факт прозвона.
        if (is_bool($params->call_up)) {
            if ($params->call_up) {
                // Опционально выбираем все, у которых нет NULL, принципиально отличается от предыдущего условия
                $qb->andWhere($qb->expr()->isNotNull("c.last_call_at"));
            } else {
                // Если по контакту не было совершено ни одного звонка, в базе данных будет значение NULL
                // Опционально выбираем все, у которых есть NULL
                $qb->andWhere($qb->expr()->isNull("c.last_call_at"));
            }
        }

        if ($params->created_at instanceof DatePeriod) {
            // Дата создания контакта (период создания контакта)
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("c.created_at", ":contact_start_created_at", ":contact_end_created_at")
                )->setParameter("contact_start_created_at", $params->created_at->getStartDate())
                ->setParameter("contact_end_created_at", $params->created_at->getEndDate());
        }

        if (!empty($params->task)) {
            $available_task_arguments = ["available", "unavailable", "overdue", "not_overdue"];

            if (!in_array($params->task, $available_task_arguments)) {
                throw new InvalidArgumentException(sprintf("Invalid argument \"%s\", available arguments [%s]", $params->task, implode(", ", $available_task_arguments)));
            }

            $qb = $qb->leftJoin("c.tasks", "tasks");

            if ($params->task == "available") {
                // Выбрать контакты у которых есть задачи
                $qb = $qb->andWhere($qb->expr()->isNotNull("tasks"));
            } elseif ($params->task == "unavailable") {

                // Выбрать контакты у которых нет задач
                $qb = $qb->andWhere($qb->expr()->isNull("tasks"));
            } elseif ($params->task == "overdue") {

                // Выбрать контакты с просроченными задачами
                $qb = $qb->andWhere("tasks.planned_for < :task_planned_for")
                    ->setParameter("task_planned_for", new DateTime());
            } elseif ($params->task == "not_overdue") {

                // Выбрать контакты с не просроченными задачами
                $qb = $qb->andWhere("tasks.planned_for > :task_planned_for")
                    ->setParameter("task_planned_for", new DateTime());
            }
        }

        // Сортировка
        if (!empty($params->sort_by)) {

            foreach ($params->sort_by as $field => $order) {
                if (!in_array($field, $this->getClassMetadata()->getFieldNames())) {
                    throw new InvalidArgumentException("The fields you specified \"$field\" does not exist.");
                }
            }

            // Сортировка
            foreach ($params->sort_by as $field => $order) {
                $qb = $qb->addOrderBy("c." . $field, $order);
            }
        } else {
            $qb = $qb->orderBy("c.id", "DESC");
        }

        $qb = $qb->groupBy("c.id");

        $qb = $qb->select(
            "CONCAT(c.last_name, ' ', c.first_name, ' ', c.middle_name) AS full_name",
            "c.region AS call_zones",
            "GROUP_CONCAT(phones.raw SEPARATOR ', ') AS call_phones",
            "c.notes",
            "c.region",
            "c.city",
            "c.address",
            "' ' AS org_name", // Организация пока под вопросом безопасности
            "DATE_FORMAT(c.created_at, '%d.%m.%Y %H:%i:%s') AS date",
            "' ' AS project_status", // Статус пока под вопросом безопасности
            "CONCAT(owner.first_name, ' ',owner.last_name ) AS employee"
        );

        $qb = $qb->setFirstResult($params->offset);
        $qb = $qb->setMaxResults($params->count);

        return $qb->getQuery()->getArrayResult();
    }

    /**
     * @param array $params
     *
     * @return array
     */
    public function findSmartSortLeads($params = []): array
    {
        $offset = (integer)$params["offset"] ?? 0;
        $count = (integer)$params["count"] ?? 100;
        $owner = (integer)$params["owner_id"] ?? 0;
        $projectSettings = $params["projectSettings"];
        $project_id = (integer)$params["project_id"] ?? 0;

        $sql = [];

        // Формируем запросы на основе настроек условий выборки у проекта
        foreach ($projectSettings as $key => $value) {

            $sql[$key] = $this->createQueryBuilder("c");

            // Порядок сортировки
            if ($value["rang_sort"]) {
                $sql[$key]->addSelect("{$value["rang_sort"]} AS rang");
            }

            // Общие параметры выборки, привязка юзера и текущего проекта
            $sql[$key]->leftJoin("c.owner", "owner")
                ->where("owner.id = {$owner}")
                ->leftJoin("c.project", "project")
                ->andWhere("project.id = {$project_id}");

            // Время у контакта по его timezone
            if ($value["contact_time"]) {
                $sql[$key]->andWhere("TIME(CONVERT_TZ(NOW(), 'SYSTEM', c.timezone)) >= '{$value["contact_time"]}'");
            }

            // Признак нового Лида
            if ($value["new_lead"]) {
                $sql[$key]->andWhere("c.used = '{$value["new_lead"]}'");
            }

            // Условие для времени звонка и время звонка
            if ($value["call_time_condition"] && $value["call_time"]) {
                // TIME(c.last_call_at) < '09:00'
                $sql[$key]->andWhere("TIME(c.last_call_at) {$value["call_time_condition"]} '{$value["call_time"]}'");
            }

            // Кол-во дней к сегодняшней дате
            if ($value["days"]) {
                $sql[$key]->andWhere("c.last_call_at >= DATE_ADD(CURRENT_DATE(), '-{$value["days"]}', 'day')");
            }

            // Кол-во звонков
            if ($value["call_count"]) {
                $sql[$key]->leftJoin(Entity\ContactHistory::class, "ch");
                $sql[$key]->andWhere("ch.contact = c.id");
                $sql[$key]->groupBy("c.id");
                $sql[$key]->having("COUNT(ch.contact) = {$value["call_count"]}");
            }

            // Статусы
            if ($value["status"]) {
                $sql[$key]->leftJoin("c.last_status", "t")
                    ->andWhere("t.name = '{$value["status"]}'");
            }
        }

        $rsm = new ResultSetMapping();
        $rsm->addEntityResult($this->getClassName(), "c");
        $rsm->addFieldResult("c", "id_0", "id");
        $rsm->addFieldResult("c", "first_name_1", "first_name");
        $rsm->addFieldResult("c", "last_name_2", "last_name");
        $rsm->addFieldResult("c", "middle_name_3", "middle_name");
        $rsm->addFieldResult("c", "city_4", "city");
        $rsm->addFieldResult("c", "region_5", "region");
        $rsm->addFieldResult("c", "address_6", "address");
        $rsm->addFieldResult("c", "notes_7", "notes");
        $rsm->addFieldResult("c", "created_at_8", "created_at");
        $rsm->addFieldResult("c", "last_call_at_9", "last_call_at");

        [$totalCount, $union] = $this->unionQueryBuilders($sql, $offset, $count);

        $nq = $this->_em->createNativeQuery($union, $rsm);

        $nq = $nq->setCacheMode(Cache::MODE_GET);
        $nq = $nq->setCacheable(true);
        $nq = $nq->setLifetime(600); // 10 min

        return ["count" => array_sum($totalCount), "result" => $nq->getResult()];
    }

    /**
     *
     * Вспомогательный метод для findSmartSortLeads
     *
     * @param array $queryBuilders
     * @param int   $offset
     * @param int   $count
     *
     * @return array
     */
    private function unionQueryBuilders(array $queryBuilders, int $offset = 0, int $count = 100): array
    {

        /**
         * Костыль для пагинации. Лучше пока не придумал. createNativeQuery не работает с Paginator да и ObjectResult.
         * @TODO Реализовать нормальную поддержку пагинации
         * @DEBUG Тут можно посмотреть количество лидов по отдельным запросам
         */
        $totalCount = array_map(function (QueryBuilder $q) {
            $q2 = clone $q;
            try {
                return $q2->select("count(c)")
                    ->getQuery()
                    ->getSingleScalarResult();
            } catch (Exception $e) {
            }
        }, $queryBuilders);

        $imploded = implode(") UNION (", array_map(function (QueryBuilder $q) {
             return $q->getQuery()->getSQL();
        }, $queryBuilders));

        // ORDER BY sclr_14 ASC
        return [$totalCount, "(" . $imploded . ") ORDER BY sclr_15 ASC LIMIT {$offset}, {$count}"];
    }
}
