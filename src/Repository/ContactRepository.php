<?php

namespace App\Repository;

use App\DBAL\ContactDetailsType;
use App\Entity\Contact;
use App\Entity\ContactTag;
use App\Entity\Task;
use App\Entity\UserGroup;
use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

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
     * @param bool|null        $is_open
     * @param bool|null        $only_new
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
        bool|null        $only_new = null,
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

        // Только новые или все кроме новых
        if (is_bool($only_new)) {
            if ($only_new) {
                $qb = $qb->andWhere($qb->expr()->isNull("c.last_call_at"));
            } else {
                $qb = $qb->andWhere($qb->expr()->isNotNull("c.last_call_at"));
            }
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
