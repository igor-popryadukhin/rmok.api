<?php


namespace Src\Service;

use DatePeriod;
use Doctrine\ORM as ORM;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\Tools\Pagination\Paginator;
use InvalidArgumentException;
use Src\DBAL\ContactHistoryType;
use Src\Entity as Entity;

/**
 * Class Statistic
 *
 * @package Src\Service
 */
class Statistic
{
    private ORM\EntityManagerInterface $entityManager;
    private ORM\Query\Expr $expr;

    /**
     * Statistic constructor.
     *
     * @param ORM\EntityManagerInterface $entityManager
     */
    public function __construct(ORM\EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
        $this->expr = $entityManager->getExpressionBuilder();
    }

    /**
     * Данные круговой диаграммы по последним звонкам.
     *
     * @param array $params
     *
     * @return array|int|string
     */
    public function pieCalls(array $params = [])
    {
        $period = key_exists("period", $params) ? $params["period"] : null;
        $owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
        $creator_id = key_exists("creator_id", $params) ? (int)$params["creator_id"] : 0;
        $group_ids = key_exists("group_ids", $params) ? (array)$params["group_ids"] : [];
        $tag_ids = key_exists("tag_ids", $params) ? (array)$params["tag_ids"] : [];
        $project_id = key_exists("project_id", $params) ? (int)$params["project_id"] : 0;
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
        $contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;

        // Основной запрос
        $qb = $this->entityManager
            ->createQueryBuilder()
            ->from(Entity\ContactHistory::class, "ch");

        // Подзапрос
        $chSsQuery = $this->lastCallHistoryIds("ch_ss");
        $qb = $qb->andWhere($this->entityManager
            ->getExpressionBuilder()
            ->in("ch.id", $chSsQuery->getDQL())
        )->setParameters($chSsQuery->getParameters()); // ВНИМАНИЕ! ЭТО ПЕРЕОПРЕДЕЛИТ ВСЕ РАНЕЕ ОБЪЯВЛЕННЫЕ ПАРАМЕТРЫ.

        $qb = $qb->leftJoin("ch.status", "ls");
        $qb = $qb->leftJoin("ls.group", "lsg");
        $qb = $qb->leftJoin("ch.project", "ch_project");

        $qb = $qb
            ->select(
                "ls.id as status_id",
                "ls.name as status_result",
                "lsg.color as status_color",
                "ch_project.name as project_name",
                "COUNT(ls.id) as total"
            );

        // В рамках временного интервала
        if ($period instanceof DatePeriod) {
            $qb = $qb->andWhere($qb
                ->expr()
                ->between("ch.created_at", ":start_created_at", ":end_created_at"));

            $qb = $qb->setParameter("start_created_at", $period->getStartDate());
            $qb = $qb->setParameter("end_created_at", $period->getEndDate());
        }

        if ($contact_created_at instanceof DatePeriod) {
            if (!in_array("contact", $qb->getAllAliases()))
                $qb = $qb->leftJoin("ch.contact", "contact");
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("contact.created_at", ":contact_start_created_at", ":contact_end_created_at")
                );

            $qb = $qb->setParameter("contact_start_created_at", $contact_created_at->getStartDate());
            $qb = $qb->setParameter("contact_end_created_at", $contact_created_at->getEndDate());
        }

        if ($status_id > 0) {
            $qb = $qb->andWhere("ch.status = :status_id");
            $qb = $qb->setParameter("status_id", $status_id);
        }

        // Владелец
        if ($owner_id > 0) {
            $qb = $qb->andWhere("ch.owner = :owner_id");
            $qb = $qb->setParameter("owner_id", $owner_id);
        }

        // Создатель
        if ($creator_id > 0) {
            $qb = $qb->andWhere("ch.creator = :creator_id");
            $qb = $qb->setParameter("creator_id", $creator_id);
        }

        // Группы
        if (count($group_ids) > 0) {
            $qb = $qb
                ->leftJoin("ch.owner", "owner")
                ->andWhere($this->entityManager
                    ->getExpressionBuilder()
                    ->in("owner.group", ":group_ids"))
                ->setParameter("group_ids", $group_ids);
        }

        // Теги
        if (count($tag_ids) > 0) {
            $qb = $qb
                ->andWhere($this->entityManager
                    ->getExpressionBuilder()
                    ->in("ch.contact", $this->entityManager
                        ->createQueryBuilder()
                        ->from(Entity\ContactTag::class, "ct")
                        ->leftJoin("ct.contact", "ct_contact")
                        ->distinct()
                        ->select("ct_contact.id")
                        ->andWhere($qb
                            ->expr()
                            ->in("ct.id", ":tag_ids")
                        )->getDQL()))
                ->setParameter("tag_ids", $tag_ids);
        }

        // Проект
        if ($project_id > 0) {
            $qb = $qb
                ->andWhere("ch.project = :project_id")
                ->setParameter("project_id", $project_id);
        }

        $qb = $qb->addOrderBy("lsg.color", "ASC"); // Сортирую по цвету группы

        $qb = $qb->addGroupBy("ls.id");
        $qb = $qb->addGroupBy("ch_project.name");

        $query = $qb->getQuery()->setLifetime(3600);

        return $query->getArrayResult();
    }

    /**
     * Вернет общее количество прозвоненных клиентов.
     *
     * @param array $params
     *
     * @return int
     */
    public function totalCallClients(array $params = []): int
    {
        $period = key_exists("period", $params) ? $params["period"] : null;
        $owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
        $creator_id = key_exists("creator_id", $params) ? (int)$params["creator_id"] : 0;
        $group_ids = key_exists("group_ids", $params) ? (array)$params["group_ids"] : [];
        $tag_ids = key_exists("tag_ids", $params) ? (array)$params["tag_ids"] : [];
        $project_id = key_exists("project_id", $params) ? (int)$params["project_id"] : 0;
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
        $contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;

        // Основной запрос
        $qb = $this->entityManager
            ->createQueryBuilder()
            ->from(Entity\ContactHistory::class, "ch");

        // Подзапрос
        $chSsQuery = $this->lastCallHistoryIds("ch_ss");
        $qb = $qb->andWhere($this->entityManager
            ->getExpressionBuilder()
            ->in("ch.id", $chSsQuery->getDQL())
        )->setParameters($chSsQuery->getParameters()); // ВНИМАНИЕ! ЭТО ПЕРЕОПРЕДЕЛИТ ВСЕ РАНЕЕ ОБЪЯВЛЕННЫЕ ПАРАМЕТРЫ.

        $qb = $qb->leftJoin("ch.status", "ls");
        $qb = $qb->leftJoin("ls.group", "lsg");

        $qb = $qb
            ->select($qb->expr()->count("ch.id"));

        // В рамках временного интервала
        if ($period instanceof DatePeriod) {
            $qb = $qb->andWhere($qb
                ->expr()
                ->between("ch.created_at", ":start_created_at", ":end_created_at"));

            $qb = $qb->setParameter("start_created_at", $period->getStartDate());
            $qb = $qb->setParameter("end_created_at", $period->getEndDate());
        }

        if ($contact_created_at instanceof DatePeriod) {
            $qb = $qb
                ->leftJoin("ch.contact", "contact")
                ->andWhere($qb
                    ->expr()
                    ->between("contact.created_at", ":contact_start_created_at", ":contact_end_created_at")
                );

            $qb = $qb->setParameter("contact_start_created_at", $contact_created_at->getStartDate());
            $qb = $qb->setParameter("contact_end_created_at", $contact_created_at->getEndDate());
        }

        if ($status_id > 0) {
            $qb = $qb->andWhere("ch.status = :status_id");
            $qb = $qb->setParameter("status_id", $status_id);
        }

        // Владелец
        if ($owner_id > 0) {
            $qb = $qb->andWhere("ch.owner = :owner_id");
            $qb = $qb->setParameter("owner_id", $owner_id);
        }

        // Создатель
        if ($creator_id > 0) {
            $qb = $qb->andWhere("ch.creator = :creator_id");
            $qb = $qb->setParameter("creator_id", $creator_id);
        }

        // Группы
        if (count($group_ids) > 0) {
            $qb = $qb
                ->leftJoin("ch.owner", "owner")
                ->andWhere($this->entityManager
                    ->getExpressionBuilder()
                    ->in("owner.group", ":group_ids"))
                ->setParameter("group_ids", $group_ids);
        }

        // Теги
        if (count($tag_ids) > 0) {
            $qb = $qb
                ->andWhere($this->entityManager
                    ->getExpressionBuilder()
                    ->in("ch.contact", $this->entityManager
                        ->createQueryBuilder()
                        ->from(Entity\ContactTag::class, "ct")
                        ->leftJoin("ct.contact", "ct_contact")
                        ->distinct()
                        ->select("ct_contact.id")
                        ->andWhere($qb
                            ->expr()
                            ->in("ct.id", ":tag_ids")
                        )->getDQL()))
                ->setParameter("tag_ids", $tag_ids);
        }

        // Проект
        if ($project_id > 0) {
            $qb = $qb
                ->andWhere("ch.project = :project_id")
                ->setParameter("project_id", $project_id);
        }

        $query = $qb->getQuery()->setLifetime(3600);

        return $query->getSingleScalarResult();
    }

    /**
     * Количество вызовов по заданным параметрам
     *
     * @param array $params
     *
     * @return int                                Возвращает количество совершённых звонков
     * @throws ORM\NoResultException
     * @throws ORM\NonUniqueResultException
     */
    public function totalCallsCount(array $params = []): int
    {
        $owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
        $creator_id = key_exists("creator_id", $params) ? (int)$params["creator_id"] : 0;
        $group_ids = key_exists("group_ids", $params) ? (array)$params["group_ids"] : [];
        $tag_ids = key_exists("tag_ids", $params) ? (array)$params["tag_ids"] : [];
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
        $project_id = key_exists("project_id", $params) ? (int)$params["project_id"] : 0;
        $contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;
        $period = key_exists("period", $params) ? $params["period"] : null;

        $qb = $this->entityManager
            ->createQueryBuilder()
            ->from(Entity\ContactHistory::class, "ch");

        if ($contact_created_at instanceof DatePeriod) {
            $qb = $qb->leftJoin("ch.contact", "contact");
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("contact.created_at", ":contact_start_created_at", ":contact_end_created_at")
                );

            $qb = $qb->setParameter("contact_start_created_at", $contact_created_at->getStartDate());
            $qb = $qb->setParameter("contact_end_created_at", $contact_created_at->getEndDate());
        }

        // За заданный период
        if ($period instanceof DatePeriod) {
            $qb = $qb->andWhere($qb
                ->expr()
                ->between("ch.created_at", ":start_created_at", ":end_created_at"));

            $qb = $qb->setParameter("start_created_at", $period->getStartDate());
            $qb = $qb->setParameter("end_created_at", $period->getEndDate());
        }

        // По создателю.
        if ($creator_id > 0) {
            $qb = $qb->andWhere("ch.creator = :creator_id");
            $qb = $qb->setParameter("creator_id", $creator_id);
        }

        // По владельцу.
        if ($owner_id > 0) {
            $qb = $qb->andWhere("ch.owner = :owner_id");
            $qb = $qb->setParameter("owner_id", $owner_id);
        }

        // По группам
        if (count($group_ids) > 0) {
            $qb = $qb->leftJoin("ch.owner", "owner");
            $qb = $qb->andWhere($this->expr->in("owner.group", ":group_ids"));
            $qb = $qb->setParameter("group_ids", $group_ids);
        }

        // Теги
        if (count($tag_ids) > 0) {
            $qb = $qb
                ->andWhere($this->entityManager
                    ->getExpressionBuilder()
                    ->in("ch.contact", $this->entityManager
                        ->createQueryBuilder()
                        ->from(Entity\ContactTag::class, "ct")
                        ->leftJoin("ct.contact", "ct_contact")
                        ->distinct()
                        ->select("ct_contact.id")
                        ->andWhere($qb
                            ->expr()
                            ->in("ct.id", ":tag_ids")
                        )->getDQL()))
                ->setParameter("tag_ids", $tag_ids);
        }

        // По статусам
        if ($status_id > 0) {
            $qb = $qb->andWhere("ch.status = :status_id");
            $qb = $qb->setParameter("status_id", $status_id);
        }

        // По проектам
        if ($project_id > 0) {
            $qb = $qb->andWhere("ch.project = :project_id");
            $qb = $qb->setParameter("project_id", $project_id);
        }

        return (int)$qb
            ->select($qb->expr()->countDistinct("ch.id"))
            ->getQuery()
            ->setLifetime(3600)
            ->getSingleScalarResult();
    }

    /**
     * Статистика по последним звонкам
     *
     * <code>
     *
     *  period              => Период времени за который будут выбраны данные.
     *  group_id            => Идентификатор группы.
     *  owner_id            => Идентификатор владелец истории.
     *  status_id           => Идентификатор владелец истории.
     *  order_by            => Поля, по которым будет осуществляться сортировка.
     *  contact_created_at  => Период времени.
     *  offset              => Смещение относительно первого найденного элемента для выборки определенного подмножества.
     *  count               => Количество возвращаемых элементов.
     *
     * </code>
     *
     * @param array $params параметры запроса.
     *
     * @return Paginator
     */
    public function lastCalls(array $params = []): Paginator
    {
        $period = key_exists("period", $params) ? $params["period"] : null;
        $owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
        $creator_id = key_exists("creator_id", $params) ? (int)$params["creator_id"] : 0;
        $group_ids = key_exists("group_ids", $params) ? (array)$params["group_ids"] : [];
        $tag_ids = key_exists("tag_ids", $params) ? (array)$params["tag_ids"] : [];
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
        $project_id = key_exists("project_id", $params) ? (int)$params["project_id"] : 0;
        $offset = key_exists("offset", $params) ? (int)$params["offset"] : 0;
        $count = key_exists("count", $params) ? (int)$params["count"] : 100;
        $contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;

        $order_by = key_exists("order_by", $params) ? (array)$params["order_by"] : [];

        $qb = $this->entityManager
            ->createQueryBuilder()
            ->distinct()
            ->select("ch")
            ->from(Entity\ContactHistory::class, "ch");

        $lchQuery = $this->lastCallHistoryIds("lch_ss");

        $qb = $qb->andWhere($qb->expr()->in("ch.id", $lchQuery->getDQL()));
        $qb = $qb->setParameters($lchQuery->getParameters());

        // В рамках временного интервала
        if ($period instanceof DatePeriod) {
            $qb = $qb->andWhere($qb
                ->expr()
                ->between("ch.created_at", ":start_created_at", ":end_created_at"));

            $qb = $qb->setParameter("start_created_at", $period->getStartDate());
            $qb = $qb->setParameter("end_created_at", $period->getEndDate());
        }

        if ($status_id > 0) {
            $qb = $qb->andWhere("ch.status = :status_id")
                ->setParameter("status_id", $status_id);
        }

        // Владелец
        if ($owner_id > 0) {
            $qb = $qb->andWhere("ch.owner = :owner_id");
            $qb = $qb->setParameter("owner_id", $owner_id);
        }

        // Создатель
        if ($creator_id > 0) {
            $qb = $qb->andWhere("ch.creator = :creator_id");
            $qb = $qb->setParameter("creator_id", $creator_id);
        }

        // Группы
        if (count($group_ids) > 0) {
            $qb = $qb
                ->andWhere($this->entityManager
                    ->getExpressionBuilder()
                    ->in("ch.owner", $this->entityManager
                        ->createQueryBuilder()
                        ->from(Entity\UserGroup::class, "ug")
                        ->leftJoin("ug.users", "ug_user")
                        ->distinct()
                        ->select("ug_user.id")
                        ->andWhere($qb
                            ->expr()
                            ->in("ug.id", ":group_ids")
                        )->getDQL()))
                ->setParameter("group_ids", $group_ids);
        }

        // Теги
        if (count($tag_ids) > 0) {
            $qb = $qb
                ->andWhere($this->entityManager
                    ->getExpressionBuilder()
                    ->in("ch.contact", $this->entityManager
                        ->createQueryBuilder()
                        ->from(Entity\ContactTag::class, "ct")
                        ->leftJoin("ct.contact", "ct_contact")
                        ->distinct()
                        ->select("ct_contact.id")
                        ->andWhere($qb
                            ->expr()
                            ->in("ct.id", ":tag_ids")
                        )->getDQL()))
                ->setParameter("tag_ids", $tag_ids);
        }

        // Проект
        if ($project_id > 0) {
            $qb = $qb
                ->andWhere("ch.project = :project_id")
                ->setParameter("project_id", $project_id);
        }

        if ($contact_created_at instanceof DatePeriod) {
            if (!in_array("contact", $qb->getAllAliases()))
                $qb = $qb->leftJoin("ch.contact", "contact");
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("contact.created_at", ":contact_start_created_at", ":contact_end_created_at")
                );

            $qb = $qb->setParameter("contact_start_created_at", $contact_created_at->getStartDate());
            $qb = $qb->setParameter("contact_end_created_at", $contact_created_at->getEndDate());
        }

        // Доступные присоединения
        $available_joins = [
            "contact",
            "status",
            "project",
            "owner",
            "creator",
            "organization"
        ];

        foreach ($order_by as $field => $value) {

            $matches = [];
            if (preg_match("/(\w+)\.(\w+)/s", $field, $matches)) {
                // Означает, что нужно присоединить таблицу для сортировки
                if (in_array($matches[1], $available_joins) and !in_array($matches[1], $qb->getAllAliases())) {
                    $qb = $qb->leftJoin("ch.$matches[1]", $matches[1])
                        ->addSelect($matches[1]);
                }

                $qb = $qb->addOrderBy("$matches[1].$matches[2]", $value);
                continue;
            }

            switch ($field) {
                case "call_duration_cmp":
                    $qb = $qb->addSelect('TIMEDIFF(ch.session_end_time, ch.session_start_time) AS HIDDEN session_duration_cmp');
                    $qb = $qb->addOrderBy("session_duration_cmp", $value);
                    break;
                case "session_duration_cmp":
                    $qb = $qb->addSelect("TIMEDIFF(ch.call_end_time, ch.call_start_time) AS HIDDEN call_duration_cmp");
                    $qb = $qb->addOrderBy("call_duration_cmp", $value);
                    break;
                default:
                    $qb = $qb->addOrderBy("ch.$field", $value);
            }
        }

        // НЕ ЛОМАТЬ ПОЖАЛУЙСТА
        if (count($order_by) == 0) {
            $qb = $qb->addOrderBy("ch.created_at", "DESC");
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return new Paginator($qb->getQuery(), true);
    }

    /**
     * Отчет по количеству вызовов
     *
     * @param array $params
     *
     * @return array|int|string
     */
    public function bars(array $params = [])
    {
        $user_ids = key_exists("user_ids", $params) ? (array)$params["user_ids"] : [];
        $group_ids = key_exists("group_ids", $params) ? (array)$params["group_ids"] : [];
        $tag_ids = key_exists("tag_ids", $params) ? (array)$params["tag_ids"] : [];
        $period = key_exists("period", $params) ? $params["period"] : null;
        $project_id = key_exists("project_id", $params) ? (int)$params["project_id"] : 0;

        // Искусственное ограничение
        if (count($user_ids) > 1000) {
            throw new InvalidArgumentException("Maximum number of items in \"user_ids\" = 1000");
        }

        // Искусственное ограничение
        if (count($group_ids) > 10) {
            throw new InvalidArgumentException("Maximum number of items in \"group_ids\" = 1000");
        }

        $qb = $this->entityManager
            ->createQueryBuilder()
            ->from(Entity\ContactHistory::class, "ch")
            ->leftJoin("ch.contact", "contact")
            ->leftJoin("ch.creator", "creator")
            ->addGroupBy("ch.creator")
            ->select($this->expr->countDistinct("creator.id"))
            ->addSelect("creator.first_name")
            ->addSelect("creator.last_name")
            ->addSelect("creator.middle_name")
            ->addSelect("creator.userpic")
            ->addSelect("count(ch) as total");


        if (count($user_ids) > 0) {
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->in("ch.creator", ":target_users"))
                ->setParameter("target_users", $user_ids);
        }

        // Группы
        if (count($group_ids) > 0) {
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->in("creator.group", ":target_groups"))
                ->setParameter("target_groups", $group_ids);
        }

        // По проектам
        if ($project_id > 0) {
            $qb = $qb->andWhere("ch.project = :project_id");
            $qb = $qb->setParameter("project_id", $project_id);
        }

        // Теги
        // Фильтрация по тегам
        if (count($tag_ids) > 0) {
            $qb = $qb
                ->andWhere($this->entityManager
                    ->getExpressionBuilder()
                    ->in("ch.contact", $this->entityManager
                        ->createQueryBuilder()
                        ->from(Entity\ContactTag::class, "ct")
                        ->leftJoin("ct.contact", "ct_contact")
                        ->distinct()
                        ->select("ct_contact.id")
                        ->andWhere($qb
                            ->expr()
                            ->in("ct.id", ":tag_ids")
                        )->getDQL()))
                ->setParameter("tag_ids", $tag_ids);
        }

        // Период времени, за который требуется выбрать данные
        if ($period instanceof DatePeriod) {
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("ch.created_at", ":start_created_at", ":end_created_at"))
                ->setParameter("start_created_at", $period->getStartDate())
                ->setParameter("end_created_at", $period->getEndDate());
        }

        return $qb
            ->orderBy("total", "DESC") // Сортирую от большего к меньшему
            ->getQuery()
            ->enableResultCache(60)
            ->getResult(AbstractQuery::HYDRATE_ARRAY);
    }


    /**
     * Поиск всех совершённых звонков в разрезе дат
     *
     *    Фактически в базу данных выполняется 2 запроса
     *  - Для получения количества
     *  - Для получения значений
     *
     * <code>
     *
     *  period              => Период времени за который будут выбраны данные.
     *  group_id            => Идентификатор группы.
     *  owner_id            => Идентификатор владелец истории.
     *  status_id           => Идентификатор владелец истории.
     *  order_by            => Поля, по которым будет осуществляться сортировка.
     *  contact_created_at  => Период времени.
     *  offset              => Смещение относительно первого найденного элемента для выборки определенного подмножества.
     *  count               => Количество возвращаемых элементов.
     *
     * </code>
     *
     * @param array $params
     *
     * @return Paginator
     *                                          результат выборки.
     */
    public function findAllCall(array $params = []): Paginator
    {
        $owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
        $creator_id = key_exists("creator_id", $params) ? (int)$params["creator_id"] : 0;
        $group_ids = key_exists("group_ids", $params) ? (array)$params["group_ids"] : [];
        $tag_ids = key_exists("tag_ids", $params) ? (array)$params["tag_ids"] : [];
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
        $project_id = key_exists("project_id", $params) ? (int)$params["project_id"] : 0;
        $contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;
        $period = key_exists("period", $params) ? $params["period"] : null;
        $offset = key_exists("offset", $params) ? (int)$params["offset"] : 0;
        $count = key_exists("count", $params) ? (int)$params["count"] : 0;

        $order_by = key_exists("order_by", $params) ? (array)$params["order_by"] : [];

        $qb = $this->entityManager->createQueryBuilder();
        $qb = $qb->select("ch");
        $qb = $qb->from(Entity\ContactHistory::class, "ch");
        // $qb = $qb->distinct();
        $qb = $qb->leftJoin("ch.contact", "contact");
        $qb = $qb->leftJoin("ch.owner", "owner");

        if (count($group_ids) > 0) {
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->in("owner.group", ":group_ids"));
            $qb = $qb->setParameter("group_ids", $group_ids);
        }

        // Фильтрация по тегам
        if (count($tag_ids) > 0) {
            $qb = $qb
                ->andWhere($this->entityManager
                    ->getExpressionBuilder()
                    ->in("ch.contact", $this->entityManager
                        ->createQueryBuilder()
                        ->from(Entity\ContactTag::class, "ct")
                        ->leftJoin("ct.contact", "ct_contact")
                        ->distinct()
                        ->select("ct_contact.id")
                        ->andWhere($qb
                            ->expr()
                            ->in("ct.id", ":tag_ids")
                        )->getDQL()))
                ->setParameter("tag_ids", $tag_ids);
        }

        if ($owner_id > 0) {
            $qb = $qb->andWhere("owner.id = :owner_id");
            $qb = $qb->setParameter("owner_id", $owner_id);
        }

        // Создатель исторической записи
        if ($creator_id > 0) {
            $qb = $qb->andWhere("ch.creator = :creator_id");
            $qb = $qb->setParameter("creator_id", $creator_id);
        }

        // Статус
        if ($status_id > 0) {
            $qb = $qb->andWhere("ch.status = :status_id");
            $qb = $qb->setParameter("status_id", $status_id);
        }

        // Проект
        if ($project_id > 0) {
            $qb = $qb->andWhere("ch.project = :project_id");
            $qb = $qb->setParameter("project_id", $project_id);
        }

        // Основной запроса
        $qb = $qb
            ->andWhere("ch.type = :type")
            ->setParameter("type", ContactHistoryType::convert(ContactHistoryType::CALL));

        if ($period instanceof DatePeriod) {
            $qb = $qb->andWhere($qb
                ->expr()
                ->between("ch.created_at", ":start_created_at", ":end_created_at"))
                ->setParameter("start_created_at", $period->getStartDate())
                ->setParameter("end_created_at", $period->getEndDate());
        }

        // Когда контакт был создан
        if ($contact_created_at instanceof DatePeriod) {
            $qb = $qb->andWhere($qb
                ->expr()
                ->between("contact.created_at", ":start_contact_created_at", ":end_contact_created_at"))
                ->setParameter("start_contact_created_at", $contact_created_at->getStartDate())
                ->setParameter("end_contact_created_at", $contact_created_at->getEndDate());
        }

        // Доступные присоединения
        $available_joins = [
            "contact",
            "status",
            "project",
            "owner",
            "creator",
            "organization"
        ];

        foreach ($order_by as $field => $value) {

            $matches = [];
            if (preg_match("/(\w+)\.(\w+)/s", $field, $matches)) {
                // Означает, что нужно присоединить таблицу для сортировки
                if (in_array($matches[1], $available_joins) and !in_array($matches[1], $qb->getAllAliases())) {
                    $qb = $qb->leftJoin("ch.$matches[1]", $matches[1])
                        ->addSelect($matches[1]);
                }

                $qb = $qb->addOrderBy("$matches[1].$matches[2]", $value);
                continue;
            }

            switch ($field) {
                case "call_duration_cmp":
                    $qb = $qb->addSelect('TIMEDIFF(ch.session_end_time, ch.session_start_time) AS HIDDEN session_duration_cmp');
                    $qb = $qb->addOrderBy("session_duration_cmp", $value);
                    break;
                case "session_duration_cmp":
                    $qb = $qb->addSelect("TIMEDIFF(ch.call_end_time, ch.call_start_time) AS HIDDEN call_duration_cmp");
                    $qb = $qb->addOrderBy("call_duration_cmp", $value);
                    break;
                default:
                    $qb = $qb->addOrderBy("ch.$field", $value);
            }
        }

        // НЕ ЛОМАТЬ ПОЖАЛУЙСТА
        if (count($order_by) == 0) {
            $qb = $qb->addOrderBy("ch.created_at", "DESC");
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return new Paginator($qb->getQuery());
    }

    /**
     * Вернёт ORM\Query последних звонков.
     * Это будет полезно для построения вложенных запросов.
     *
     * @param string $alias
     *
     * @return ORM\Query
     */
    private function lastCallHistoryIds(string $alias): ORM\Query
    {
        $qb = $this->entityManager
            ->createQueryBuilder()
            ->from(Entity\ContactHistory::class, $alias)
            ->groupBy("$alias.contact");

        return $qb
            ->select($qb
                ->expr()
                ->max("$alias.id")
            )->getQuery();
    }
}