<?php

namespace App\Repository;

use App\DBAL\ContactDetailsType;
use App\DTO\ContactRepositoryFindContactsParams;
use App\Entity\Contact;
use App\Entity\ContactTag;
use App\Entity\Task;
use App\Entity\UserGroup;
use DatePeriod;
use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use InvalidArgumentException;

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
     * @param string|null      $q
     * @param int              $project_id
     * @param int              $group_id
     * @param int              $owner_id
     * @param array            $status_ids
     * @param array            $tag_ids
     * @param int              $timezone_id
     * @param \DatePeriod|null $created_at
     * @param bool|null        $called
     * @param string|null      $task
     * @param int              $offset
     * @param int              $count
     * @param array            $order_by
     *
     * @return \Doctrine\ORM\Tools\Pagination\Paginator
     */
    public function fetch(
        string|null      $q = null,
        int              $project_id = 0,
        int              $group_id = 0,
        int              $owner_id = 0,
        array            $status_ids = [],
        array            $tag_ids = [],
        int              $timezone_id = 0,
        \DatePeriod|null $created_at = null,
        bool|null        $called = null,
        string|null      $task = null,
        bool|null        $is_open = null,
        int              $offset = 0,
        int              $count = 100,
        array            $order_by = []
    ): Paginator
    {
        $qb = $this->createQueryBuilder("c");
        $qb = $qb->select("c.id as id")
            ->addSelect("c.first_name")
            ->addSelect("c.last_name")
            ->addSelect("c.middle_name")
            ->addSelect("c.middle_name")
            ->addSelect("c.middle_name")
            ->addSelect("status.id as status_id")
            ->addSelect("status.name as status_name")
            ->addSelect("status_group.color as status_color")
            ->addSelect("project.id as project_id")
            ->addSelect("project.name as project_name")
            ->addSelect("owner.id as owner_id")
            ->addSelect("owner.first_name as owner_first_name")
            ->addSelect("owner.last_name as owner_last_name")
            ->addSelect("owner.middle_name as owner_middle_name")
            ->addSelect("c.last_call_at as last_call_at")
            ->addSelect("c.created_at as created_at");

        $qb = $qb->leftJoin("c.project", "project");
        $qb = $qb->leftJoin("c.owner", "owner");
        $qb = $qb->leftJoin("c.last_status", "status");
        $qb = $qb->leftJoin("status.group", "status_group");

        // Проект
        if (!is_null($q)) {
            $qb = $qb->andWhere("MATCH(c.first_name, c.last_name, c.middle_name) AGAINST(:q IN BOOLEAN MODE) > 1");
            $qb = $qb->setParameter("q", "$q");
        }

        // Проект
        if ($project_id > 0) {
            $qb = $qb->andWhere("c.project = :project_id")
                ->setParameter("project_id", $project_id);
        }

        // Группа
        if ($group_id > 0) {
            $qbGroups = $this->getEntityManager()->createQueryBuilder();
            $qbGroups = $qbGroups->select("sq_ug_users.id");
            $qbGroups = $qbGroups->distinct();
            $qbGroups = $qbGroups->from(UserGroup::class, "sq_ug");
            $qbGroups = $qbGroups->leftJoin("sq_ug.users", "sq_ug_users");

            $qbGroups = $qbGroups->andWhere("sq_ug.id = :group_id")
                ->setParameter("group_id", $group_id);

            $qb = $qb->andWhere($qb->expr()->in("c.owner", $qbGroups->getDQL()));
            $qbGroups->getParameters()->forAll(function ($key, Parameter $element) use ($qb) {
                $qb->setParameter($element->getName(), $element->getValue(), $element->getType());
                return true;
            });
        }

        // Владелец
        if ($owner_id > 0) {
            $qb = $qb->andWhere("c.owner = :owner_id")
                ->setParameter("owner_id", $owner_id);
        }

        // Статусы
        if (count($status_ids) > 0) {
            if (in_array(0, $status_ids)) {
                unset($status_ids[array_search(0, $status_ids)]);
                if (count($status_ids) > 0) {
                    // Со статусами и без статусов
                    $qb = $qb
                        ->andWhere($qb->expr()->in("c.last_status", ":status_ids"))
                        ->orWhere($qb->expr()->isNull("c.last_status"))
                        ->setParameter("status_ids", $status_ids);
                } else {
                    // Без статусов
                    $qb = $qb->andWhere($qb->expr()->isNull("c.last_status"));
                }
            } else {
                // Со статусами
                $qb = $qb
                    ->andWhere($qb->expr()->in("c.last_status", ":status_ids"))
                    ->setParameter("status_ids", $status_ids);
            }
        }

        // Теги
        if (count($tag_ids) > 0) {

            $qbTags = $this->getEntityManager()
                ->createQueryBuilder();

            $qbTags = $qbTags->select("ct_contact.id")->distinct();
            $qbTags = $qbTags->from(ContactTag::class, "ct");
            $qbTags = $qbTags->leftJoin("ct.contact", "ct_contact");

            if (in_array(0, $tag_ids)) {
                unset($tag_ids[array_search(0, $tag_ids)]);
                if (count($tag_ids) > 0) {
                    // Со статусами и без статусов
                    $qbTags = $qbTags
                        ->andWhere($qbTags->expr()->in("ct.id", ":tag_ids"))
                        ->orWhere($qbTags->expr()->isNull("ct.id"))
                        ->setParameter("tag_ids", $tag_ids);
                } else {
                    // Без статусов
                    $qbTags = $qbTags->andWhere($qbTags->expr()->isNull("ct.id"));
                }
            } else {
                // Со статусами
                $qbTags = $qbTags
                    ->andWhere($qbTags->expr()->in("ct.id", ":tag_ids"))
                    ->setParameter("tag_ids", $tag_ids);
            }

            $qb = $qb->andWhere($qb->expr()->in("c.id", $qbTags->getDQL()));
            $qbTags->getParameters()->forAll(function ($key, Parameter $element) use ($qb) {
                $qb->setParameter($element->getName(), $element->getValue(), $element->getType());
                return true;
            });
        }

        // Временная зона
        if ($timezone_id > 0) {
            $qb = $qb->andWhere("c.timezone = :timezone_id")
                ->setParameter("timezone_id", $timezone_id);
        }

        // Период создания контактов
        if ($created_at instanceof \DatePeriod) {
            $qb = $qb->andWhere($qb->expr()
                ->between("c.created_at", ":created_at_start", ":created_at_end"))
                ->setParameter("created_at_start", $created_at->getStartDate())
                ->setParameter("created_at_end", $created_at->getEndDate());
        }

        // Прозвоненные/Не прозвоненные
        if (gettype($called) === "boolean") {
            if ($called) {
                $qb = $qb->andWhere($qb->expr()->isNotNull("c.last_call_at"));
            } else {
                $qb = $qb->andWhere($qb->expr()->isNull("c.last_call_at"));
            }
        }

        if (gettype($task) === "string") {
            $qbTasks = $this->getEntityManager()->createQueryBuilder();
            $qbTasks = $qbTasks->select("task_contact.id");
            $qbTasks = $qbTasks->distinct();
            $qbTasks = $qbTasks->from(Task::class, "task");
            $qbTasks = $qbTasks->leftJoin("task.contact", "task_contact");

            $qbTasks = $qbTasks->andWhere("task_contact.id = c.id");

            // TODO: Требует оптимизации
            switch ($task) {
                case "available":
                {
                    // Все контакты у которых есть открытые задачи.
                    $qbTasks = $qbTasks->andWhere("task.state = 0");
                    break;
                }
                case "unavailable":
                {
                    // Выбрать контакты без открытых задач.
                    $qbTasks = $qbTasks->andWhere("task.state = 1");
                    break;
                }
                case "overdue":
                {
                    // Выбрать контакты с просроченными задачами и статусом pending
                    $qbTasks = $qbTasks
                        ->andWhere("task.planned_for < :task_planned_for")
                        ->andWhere("task.state = 0")
                        ->setParameter("task_planned_for", new DateTime("now"));
                    break;
                }
                case "not_overdue":
                {
                    // Выбрать контакты с не просроченными задачами и статусом pending
                    $qbTasks = $qbTasks
                        ->andWhere("task.planned_for > :task_planned_for")
                        ->andWhere("task.state = 0")
                        ->setParameter("task_planned_for", new DateTime("now"));
                    break;
                }
            }

            $qb = $qb->andWhere($qb->expr()->in("c.id", $qbTasks->getDQL()));
            $qbTasks->getParameters()->forAll(function ($key, Parameter $element) use ($qb) {
                $qb->setParameter($element->getName(), $element->getValue(), $element->getType());
                return true;
            });

        }

        // Открытые или закрытые контакты
        if (is_bool($is_open)) {
            $qb = $qb->andWhere("c.open = :open")
                ->setParameter("open", $is_open);
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        foreach ($order_by as $name => $item) {
            $qb = $qb->addOrderBy($name, $item);
        }

        return (new Paginator($qb->getQuery()))
            ->setUseOutputWalkers(false);
    }

    /**
     * Поиск контакта по номеру телефона.
     *
     * @param string $phone
     * @param int    $project_id
     *
     * @return \App\Entity\Contact|null
     * @throws \Doctrine\ORM\NonUniqueResultException
     */
    public function findByPhoneNumber(
        string $phone,
        int    $project_id = 0
    ): Contact|null
    {
        $qb = $this->createQueryBuilder("c")
            ->leftJoin("c.contact_details", "contact_details");

        $qb = $qb->andWhere("(contact_details.value = :phone and contact_details.type = :type)")
            ->setParameter("phone", $phone)
            ->setParameter("type", ContactDetailsType::convert(ContactDetailsType::PHONE, "db"));

        // Поиск внутри проекта если он есть
        if ($project_id) {
            $qb = $qb->andWhere("(c.project = :project_id or c.project is null)")
                ->setParameter("project_id", $project_id);
        }

        return $qb->getQuery()
            ->setMaxResults(1)
            ->getOneOrNullResult();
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
     *
     * @return array
     * @deprecated
     */
    public function getContactsToExport(ContactRepositoryFindContactsParams $params)
    {
        $qb = $this->createQueryBuilder("c");

        // Добавить в выборку для того, что бы повысить производительность
        $qb = $qb->leftJoin("c.organization", "organization")->addSelect("organization");
        $qb = $qb->leftJoin("c.project", "project")->addSelect("project");
        $qb = $qb->leftJoin("c.owner", "owner")->addSelect("owner");
        $qb = $qb->leftJoin("c.contact_details_default", "contact_details_default")->addSelect("contact_details_default");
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

    /**
     * @param \Doctrine\Common\Collections\Criteria $criteria
     *
     * @return iterable
     * @throws \Doctrine\ORM\Query\QueryException
     */
    public function toIterable(Criteria $criteria): iterable
    {
        return $this
            ->createQueryBuilder("c")
            ->addCriteria($criteria)
            ->getQuery()
            ->disableResultCache()
            ->toIterable();
    }
}
