<?php

namespace Src\Repository;

use DatePeriod;
use DateTime;
use DateTimeZone;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Cache;
use Doctrine\ORM\NativeQuery;
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use Exception;
use InvalidArgumentException;
use Src\Classes\NativePaginator;
use Src\DTO\ContactItemDTO;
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
     * Выполняет поиск контактов по первичным ключам.
     *
     * @param array $ids
     *
     * @return \Doctrine\ORM\NativeQuery
     */
    public function findContactsByIds(array $ids): NativeQuery
    {
        $fields = [
            "id" => "c.id as id",
            "name" => "TRIM(CONCAT_WS(' ', c.last_name, c.first_name, c.middle_name)) as `name`",
            // Владелец
            "owner_id" => "u.id as owner_id",
            "owner_first_name" => "u.first_name as owner_first_name",
            "owner_last_name" => "u.last_name as owner_last_name",
            "owner_middle_name" => "u.middle_name as owner_middle_name",
            // Проект
            "project_id" => "p.id as project_id",
            "project_name" => "p.name as project_name",
            // Статус
            "status_id" => "s.id as status_id",
            "status_name" => "s.name as status_name",
            "status_color" => "sg.color as status_color",
            // Теги и Телефоны
            "tags" => "GROUP_CONCAT(DISTINCT ct.name SEPARATOR ', ') as tags",
            "phones" => "GROUP_CONCAT(DISTINCT cp.raw SEPARATOR ', ') as phones",

            "timezone" => "c.timezone as timezone",
            "last_call_at" => "CONVERT_TZ(c.last_call_at, '+00:00', '+3:00') as last_call_at", // TODO: Динамически изменяемое значение.
            "created_at" => "CONVERT_TZ(c.created_at, '+00:00', '+3:00') as created_at", // TODO: Динамически изменяемое значение.

            // Дополнительная информация о контакте
            "notes" => "c.notes as notes",
            "region" => "c.region as region",
            "city" => "c.city as city",
            "address" => "c.address as address"
        ];

        $types = [
            "id" => "integer",
            "name" => "string",
            "owner_id" => "integer",
            "project_id" => "integer",
            "created_at" => "datetime",
            "last_call_at" => "datetime"
        ];

        $paramsCollection = new ArrayCollection();
        $whereCollection = [];
        $whereCollection[] = "c.deleted_at is null"; // Не удалённые контакты
        $whereCollection[] = "c.organization_id = 1";

        $tag_ids = join(",", $ids);
        $whereCollection[] = "ctt.tag_id IN ($tag_ids)";

        $where = "";
        if (count($whereCollection) > 0) {
            $where = "WHERE " . join(" AND ", $whereCollection);
        }

        //<editor-fold desc="SQL запрос">
        $select = join(",", $fields);
        $sql = "
            SELECT $select
            FROM contacts c
                LEFT JOIN contacts_phones cp ON cp.contact_id = c.id
                LEFT JOIN users u ON u.id = c.owner_id
                LEFT JOIN contacts_to_tags ctt ON ctt.contact_id = c.id
                LEFT JOIN contacts_tags ct ON ct.id = ctt.tag_id
                LEFT JOIN tasks t ON t.contact_id = c.id
                LEFT JOIN projects p ON p.id = c.project_id
                LEFT JOIN statuses s ON s.id = c.last_status_id
                LEFT JOIN statuses_groups sg ON sg.id = s.group_id
            $where
            GROUP BY c.id
        ";
        //</editor-fold>

        $rsm = new ResultSetMapping();

        $index = 0;
        foreach ($fields as $field => $value) {
            $rsm->newObjectMappings[$field] = [
                "fieldName" => $field,
                "argIndex" => $index++,
                "className" => ContactItemDTO::class,
                "objIndex" => 0
            ];
            $rsm->scalarMappings[$field] = $value;

            $rsm->typeMappings[$field] = $types[$field] ?? "string";
        }

        return $this->getEntityManager()
            ->createNativeQuery($sql, $rsm)
            ->setParameters($paramsCollection);
    }

    /**
     * @param array $params
     *
     * @return \Src\Classes\NativePaginator
     * @throws \Exception
     */
    public function findContacts(array $params): NativePaginator
    {
        $paramsCollection = new ArrayCollection();
        $orderByCollection = [];
        $whereCollection = [];
        $whereCollection[] = "c.deleted_at IS NULL";
        $whereCollection[] = "c.organization_id = 1";

        //<editor-fold desc="Параметры для выполнения запроса.">

        //<editor-fold desc="По первичному ключу IN (1,2,3,...)">
        if (key_exists("ids", $params)) {
            // Конечно это не безопасно, есть вариант лучше?
            $ids = join(",", $params["ids"]);
            $whereCollection[] = "c.id IN ($ids)";
        }
        //</editor-fold>

        //<editor-fold desc="Полнотекстовый поиск.">
        if (key_exists("q", $params)) {
            $whereCollection[] = "MATCH(c.first_name, c.last_name, c.middle_name) AGAINST(:q IN BOOLEAN MODE) > 0.1";
            $paramsCollection->add(new Parameter("q", $params["q"], "string"));
        }
        //</editor-fold>

        //<editor-fold desc="Поиск по номеру телефона">
        if (key_exists("q_by_phone", $params)) {
            $whereCollection[] = "cp.raw LIKE :q_by_phone";
            $paramsCollection->add(new Parameter("q_by_phone", "%" . $params["q_by_phone"] . "%", "string"));
        }
        //</editor-fold>

        //<editor-fold desc="Фильтрация по проекту">
        if (key_exists("project_id", $params)) {
            $whereCollection[] = "c.project_id = :project_id";
            $paramsCollection->add(new Parameter("project_id", $params["project_id"], "integer"));
        }
        //</editor-fold>

        //<editor-fold desc="Фильтрация по владельцу">
        if (key_exists("owner_id", $params)) {
            $whereCollection[] = "c.owner_id = :owner_id";
            $paramsCollection->add(new Parameter("owner_id", $params["owner_id"], "integer"));
        }
        //</editor-fold>

        //<editor-fold desc="Фильтрация по группе пользователя">
        if (key_exists("user_group_id", $params)) {
            $whereCollection[] = "u.group_id = :user_group_id";
            $paramsCollection->add(new Parameter("user_group_id", $params["user_group_id"], "integer"));
        }
        //</editor-fold>

        //<editor-fold desc="Фильтрация по статусам">
        if (key_exists("status_ids", $params)) {
            if (count($params["status_ids"]) > 0) {
                if (in_array(0, $params["status_ids"])) {
                    // Удалить элемент с нулевым значением.
                    unset($params["status_ids"][array_search(0, $params["status_ids"])]);

                    // Если статусы остались, то совмещаем 2 условия
                    if (count($params["status_ids"]) > 0) {
                        $status_ids = join(",", $params["status_ids"]);
                        $whereCollection[] = "(c.last_status_id IN ($status_ids) OR c.last_status_id IS NULL)";
                    } else {
                        // Выбрать все записи без статуса.
                        $whereCollection[] = "c.last_status_id IS NULL";
                    }
                } else {
                    $status_ids = join(",", $params["status_ids"]);
                    $whereCollection[] = "c.last_status_id IN ($status_ids)";
                }


            }
        }
        //</editor-fold>

        //<editor-fold desc="Фильтрация по тегам">
        if (count(($params["tag_ids"] ?? [])) > 0) {
            if (in_array(0, $params["tag_ids"])) {
                // Все контакты без тегов
                unset($params["tag_ids"][array_search(0, $params["tag_ids"])]);

                if (count($params["tag_ids"]) > 0) {
                    // see: https://www.doctrine-project.org/projects/doctrine-dbal/en/latest/reference/data-retrieval-and-manipulation.html#list-of-parameters-conversion
                    $tag_ids = join(",", $params["tag_ids"]);
                    $whereCollection[] = "((SELECT COUNT(*) FROM contacts_to_tags WHERE contact_id = c.id) = 0 OR ctt.tag_id IN ($tag_ids))";
                } else {
                    $whereCollection[] = "(SELECT COUNT(*) FROM contacts_to_tags WHERE contact_id = c.id) = 0";
                }

            } else {
                // see: https://www.doctrine-project.org/projects/doctrine-dbal/en/latest/reference/data-retrieval-and-manipulation.html#list-of-parameters-conversion
                $tag_ids = join(",", $params["tag_ids"]);
                $whereCollection[] = "ctt.tag_id IN ($tag_ids)";
            }
        }
        //</editor-fold>

        //<editor-fold desc="Фильтрация по задачам">
        if (key_exists("task", $params)) {
            if ($params["task"] == "available") {
                // Все контакты у которых есть открытые задачи.
                $whereCollection[] = "(SELECT COUNT(*) FROM tasks t1 WHERE t1.contact_id = c.id AND t1.state = 0) > 0";
            } elseif ($params["task"] == "unavailable") {
                // Выбрать контакты без открытых задач.
                $whereCollection[] = "c.tasks_pending_count = 0";
            } elseif ($params["task"] == "overdue") {
                // Выбрать контакты с просроченными задачами и статусом pending
                $whereCollection[] = "t.planned_for < :task_planned_for AND t.state = 0 AND t.contact_id = c.id";
                $paramsCollection->add(new Parameter("task_planned_for", (new DateTime("now"))->setTimezone(new DateTimeZone("UTC"))->format("Y-m-d H:i:s"), "string"));

            } elseif ($params["task"] == "not_overdue") {
                // Выбрать контакты с не просроченными задачами и статусом pending
                $whereCollection[] = "t.planned_for > :task_planned_for AND t.state = 0 AND t.contact_id = c.id";
                $paramsCollection->add(new Parameter("task_planned_for", (new DateTime("now"))->setTimezone(new DateTimeZone("UTC"))->format("Y-m-d H:i:s"), "string"));
            }
        }
        //</editor-fold>

        //<editor-fold desc="Фильтрация по дате создания контакта">
        if (($params["contact_created_at"] ?? null) instanceof DatePeriod) {
            /** @var \DatePeriod $contactCreatedAt */
            $contactCreatedAt = $params["contact_created_at"];

            /** @var DateTime $contactCreatedAtStart */
            $contactCreatedAtStart = $contactCreatedAt->getStartDate();
            $contactCreatedAtStart->setTimezone(new DateTimeZone("UTC"));
            /** @var DateTime $contactCreatedAtStart */
            $contactCreatedAtEnd = $contactCreatedAt->getEndDate();
            $contactCreatedAtEnd->setTimezone(new DateTimeZone("UTC"));

            $whereCollection[] = "c.created_at BETWEEN :contact_created_at_start AND :contact_created_at_end";

            $paramsCollection->add(new Parameter("contact_created_at_start", $contactCreatedAtStart->format("Y-m-d H:i:s"), "string"));
            $paramsCollection->add(new Parameter("contact_created_at_end", $contactCreatedAtEnd->format("Y-m-d H:i:s"), "string"));
        }
        //</editor-fold>

        //<editor-fold desc="Фильтрация по utc_offset">
        if (key_exists("utc_offset", $params)) {
            $whereCollection[] = "c.utc_offset = :utc_offset";
            $paramsCollection->add(new Parameter("utc_offset", $params["utc_offset"], "integer"));
        }
        //</editor-fold>

        //<editor-fold desc="Факт наличия хотя бы одного звонка">
        if (isset($params["calling"])) {
            if ($params["calling"]) {
                $whereCollection[] = "c.last_call_at IS NOT NULL";
            } else {
                $whereCollection[] = "c.last_call_at IS NULL";
            }
        }
        //</editor-fold>

        //<editor-fold desc="Ограничение/Смещение">
        $limitationCollection = [];
        $limitation = "";

        if (key_exists("count", $params)) {
            $limitationCollection[] = "LIMIT :count";
            $paramsCollection->add(new Parameter("count", (integer)$params["count"], "integer"));
        }

        if (key_exists("offset", $params)) {
            $limitationCollection[] = "OFFSET :offset";
            $paramsCollection->add(new Parameter("offset", (integer)$params["offset"], "integer"));
        }

        if (count($limitationCollection) > 0) {
            $limitation = join(" ", $limitationCollection);
        }
        //</editor-fold>
        //</editor-fold>

        $where = "";
        if (count($whereCollection) > 0) {
            $where = "WHERE " . join(" AND ", $whereCollection);
        }


        //<editor-fold desc="Сортировка">
        $orderBy = "";
        if (isset($params["order_by"]) && isset($params["order_direction"])) {
            $direction = $params["order_direction"] ?? "asc";
            switch ($params["order_by"]) {
                case "contact_name": {
                    $orderByCollection[] = "`name` $direction";
                    break;
                }
                case "project": {
                    $orderByCollection[] = "project_id $direction";
                    break;
                }
                case "created_at": {
                    $orderByCollection[] = "created_at $direction";
                    break;
                }
                case "last_call_at": {
                    $orderByCollection[] = "last_call_at $direction";
                    break;
                }
                default: {
                    $orderByCollection[] = "id DESC";
                }
            }
            $orderBy = "ORDER BY " . join(", ", $orderByCollection);
        }
        //</editor-fold>

        $fields = [
            "id" => "c.id as id",
            "name" => "TRIM(CONCAT_WS(' ', c.last_name, c.first_name, c.middle_name)) as `name`",
            // Владелец
            "owner_id" => "u.id as owner_id",
            "owner_first_name" => "u.first_name as owner_first_name",
            "owner_last_name" => "u.last_name as owner_last_name",
            "owner_middle_name" => "u.middle_name as owner_middle_name",
            // Проект
            "project_id" => "p.id as project_id",
            "project_name" => "p.name as project_name",
            // Статус
            "status_id" => "s.id as status_id",
            "status_name" => "s.name as status_name",
            "status_color" => "sg.color as status_color",
            // Теги и Телефоны
            "tags" => "GROUP_CONCAT(DISTINCT ct.name SEPARATOR ', ') as tags",
            "phones" => "GROUP_CONCAT(DISTINCT cp.raw SEPARATOR ', ') as phones",

            "timezone" => "c.timezone as timezone",
            "last_call_at" => "c.last_call_at as last_call_at",
            "created_at" => "c.created_at as created_at",

            // Дополнительная информация о контакте
            "notes" => "c.notes as notes",
            "region" => "c.region as region",
            "city" => "c.city as city",
            "address" => "c.address as address"
        ];

        $types = [
            "id" => "integer",
            "name" => "string",
            "owner_id" => "integer",
            "project_id" => "integer",
            "timezone" => "timezone",
            "created_at" => "datetime",
            "last_call_at" => "datetime"
        ];

        //<editor-fold desc="SQL запрос">
        $select = join(",", $fields);
        $sql = "
            SELECT $select
            FROM contacts c
                LEFT JOIN contacts_phones cp ON cp.contact_id = c.id
                LEFT JOIN users u ON u.id = c.owner_id
                LEFT JOIN contacts_to_tags ctt ON ctt.contact_id = c.id
                LEFT JOIN contacts_tags ct ON ct.id = ctt.tag_id
                LEFT JOIN tasks t ON t.contact_id = c.id
                LEFT JOIN projects p ON p.id = c.project_id
                LEFT JOIN statuses s ON s.id = c.last_status_id
                LEFT JOIN statuses_groups sg ON sg.id = s.group_id
            $where
            GROUP BY c.id $orderBy $limitation
        ";
        //</editor-fold>

        $rsm = new ResultSetMapping();

        $this->resultSetMapping($rsm, $fields, $types, ContactItemDTO::class);

        $nq = $this->getEntityManager()
            ->createNativeQuery($sql, $rsm)
            ->setParameters($paramsCollection);

        return new NativePaginator($nq);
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
     * @deprecated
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
     * @deprecated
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

    /**
     * @param \Doctrine\ORM\Query\ResultSetMapping $rsm
     * @param array                                $fields
     * @param array                                $types
     * @param string                               $class
     */
    private function resultSetMapping(ResultSetMapping $rsm, array $fields, array $types, string $class)
    {
        $index = 0;
        foreach ($fields as $field => $value) {
            $rsm->newObjectMappings[$field] = [
                "fieldName" => $field,
                "argIndex" => $index++,
                "className" => $class,
                "objIndex" => 0
            ];
            $rsm->scalarMappings[$field] = $value;
            $rsm->typeMappings[$field] = $types[$field] ?? "string";
        }
    }
}
