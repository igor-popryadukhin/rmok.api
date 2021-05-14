<?php


namespace Src\Service;

use DatePeriod;
use Doctrine\ORM as ORM;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\Tools\Pagination\Paginator;
use InvalidArgumentException;
use Src\Classes\DateRange;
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
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
        $contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;

        // Основной запрос
        $qb = $this->entityManager
            ->createQueryBuilder()
            ->from(Entity\ContactHistory::class, "ch");

        // Подзапрос
        $chSsQuery = $this->lastCallHistoryIds("ch_ss", $params);
        $qb = $qb->andWhere($this->entityManager
            ->getExpressionBuilder()
            ->in("ch.id", $chSsQuery->getDQL())
        )->setParameters($chSsQuery->getParameters()); // ВНИМАНИЕ! ЭТО ПЕРЕОПРЕДЕЛИТ ВСЕ РАНЕЕ ОБЪЯВЛЕННЫЕ ПАРАМЕТРЫ.

        $qb = $qb->leftJoin("ch.status", "ls");
        $qb = $qb->leftJoin("ls.group", "lsg");

        $qb = $qb
            ->select(
                "ls.id as status_id",
                "ls.name as status_result",
                "lsg.color as status_color",
                "COUNT(ls.id) as total"
            );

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

        $qb = $qb->addOrderBy("lsg.color", "ASC"); // Сортирую по цвету группы

        $qb = $qb->addGroupBy("ls.id");

        $query = $qb->getQuery()->setLifetime(3600);

        return $query->getArrayResult();
    }

    /**
     * Вернет общее количество прозвоненных клиентов.
     *
     * @param array $params
     *
     * @return int
     * @throws ORM\NoResultException
     * @throws ORM\NonUniqueResultException
     */
    public function totalCallClients(array $params = []): int
    {
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
        $contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;

        // Основной запрос
        $qb = $this->entityManager
            ->createQueryBuilder()
            ->from(Entity\ContactHistory::class, "ch");

        // Подзапрос
        $chSsQuery = $this->lastCallHistoryIds("ch_ss", $params);
        $qb = $qb->andWhere($this->entityManager
            ->getExpressionBuilder()
            ->in("ch.id", $chSsQuery->getDQL())
        )->setParameters($chSsQuery->getParameters()); // ВНИМАНИЕ! ЭТО ПЕРЕОПРЕДЕЛИТ ВСЕ РАНЕЕ ОБЪЯВЛЕННЫЕ ПАРАМЕТРЫ.

        $qb = $qb->leftJoin("ch.status", "ls");
        $qb = $qb->leftJoin("ls.group", "lsg");

        $qb = $qb
            ->select($qb->expr()->count("ls.id"));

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
        $creator_id = key_exists("creator_id", $params) ? (int)$params["creator_id"] : 0;
        $group_ids = key_exists("group_ids", $params) ? (array)$params["group_ids"] : [];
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

        // По группам
        if (count($group_ids) > 0) {
            $qb = $qb->leftJoin("ch.owner", "owner");
            $qb = $qb->andWhere($this->expr->in("owner.group", ":group_ids"));
            $qb = $qb->setParameter("group_ids", $group_ids);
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
        $owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
        $creator_id = key_exists("creator_id", $params) ? (int)$params["creator_id"] : 0;
        $group_ids = key_exists("group_ids", $params) ? (array)$params["group_ids"] : [];
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
        $project_id = key_exists("project_id", $params) ? (int)$params["project_id"] : 0;
        $contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;
        $period = key_exists("period", $params) ? $params["period"] : null;
        $order_by = key_exists("order_by", $params) ? (array)$params["order_by"] : [];
        $offset = key_exists("offset", $params) ? (int)$params["offset"] : 0;
        $count = key_exists("count", $params) ? (int)$params["count"] : 100;

        $qbCh2 = $this->entityManager
            ->createQueryBuilder()
            ->from(Entity\ContactHistory::class, "ch2");

        $qbCh2 = $qbCh2->select($qbCh2->expr()->max("ch2.id"));
        $qbCh2 = $qbCh2->leftJoin("ch2.owner", "owner2");
        $qbCh2 = $qbCh2->leftJoin("ch2.contact", "contact2");
        $qbCh2 = $qbCh2->addGroupBy("contact2.id");
        $qbCh2 = $qbCh2->andWhere("ch2.type = :type");
        $qbCh2 = $qbCh2
            ->andWhere($qbCh2
                ->expr()
                ->between("ch2.created_at", ":start_created_at", ":end_created_at")
            );

        if ($owner_id > 0) {
            $qbCh2 = $qbCh2->andWhere("ch2.owner = :owner_id");
        }

        if ($creator_id > 0) {
            $qbCh2 = $qbCh2->andWhere("ch2.creator = :creator_id");
        }

        // Группы
        if (count($group_ids) > 0) {
            $qbCh2 = $qbCh2
                ->andWhere($qbCh2
                    ->expr()
                    ->in("owner2.group", ":group_ids"));
        }

        // Статус
        if ($status_id > 0) {
            $qbCh2 = $qbCh2->andWhere("contact2.last_status = :status_id");
        }

        // Проект
        if ($project_id > 0) {
            $qbCh2 = $qbCh2->andWhere("ch2.project = :project_id");
        }

        if ($contact_created_at instanceof DatePeriod) {
            $qbCh2 = $qbCh2
                ->andWhere($qbCh2
                    ->expr()
                    ->between("contact2.created_at", ":contact_start_created_at", ":contact_end_created_at")
                );
        }

        $qb = $this->entityManager
            ->createQueryBuilder()
            ->select("ch")
            ->from(Entity\ContactHistory::class, "ch");

        $qb = $qb->leftJoin("ch.contact", "contact");
        $qb = $qb->andWhere($qb->expr()->in("ch.id", $qbCh2->getDQL()));

        $qb = $qb->setParameter("type", ContactHistoryType::convert(ContactHistoryType::CALL));

        if ($period instanceof DatePeriod) {
            $qb = $qb->setParameter("start_created_at", $period->getStartDate());
            $qb = $qb->setParameter("end_created_at", $period->getEndDate());
        }

        // По дате создания контакта
        if ($contact_created_at instanceof DatePeriod) {
            $qb = $qb->setParameter("contact_start_created_at", $contact_created_at->getStartDate());
            $qb = $qb->setParameter("contact_end_created_at", $contact_created_at->getEndDate());
        }

        if ($owner_id > 0) {
            $qb = $qb->setParameter("owner_id", $owner_id);
        }

        if ($creator_id > 0) {
            $qb = $qb->setParameter("creator_id", $creator_id);
        }

        if (count($group_ids) > 0) {
            $qb = $qb->setParameter("group_ids", $group_ids);
        }

        if ($status_id > 0) {
            $qb = $qb->setParameter("status_id", $status_id);
        }

        // Проект
        if ($project_id > 0) {
            $qb = $qb->setParameter("project_id", $project_id);
        }

        foreach ($order_by as $field => $order) {
            $qb = $qb->addOrderBy($field, strtoupper($order));
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return new Paginator($qb->getQuery());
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

        $qbMain = $this->entityManager
            ->createQueryBuilder()
            ->from(Entity\ContactHistory::class, "ch")
            ->leftJoin("ch.contact", "contact")
            ->leftJoin("ch.owner", "owner")
            ->addGroupBy("ch.owner")
            ->select($this->expr->countDistinct("owner.id"))
            ->addSelect("owner.first_name")
            ->addSelect("owner.last_name")
            ->addSelect("owner.middle_name")
            ->addSelect("owner.userpic")
            ->addSelect("count(ch) as total");


        if (count($user_ids) > 0) {
            $qbMain = $qbMain
                ->andWhere($qbMain
                    ->expr()
                    ->in("ch.owner", ":target_users"))
                ->setParameter("target_users", $user_ids);
        }

        // Группы
        if (count($group_ids) > 0) {
            $qbMain = $qbMain
                ->andWhere($qbMain
                    ->expr()
                    ->in("owner.group", ":target_groups"))
                ->setParameter("target_groups", $group_ids);
        }

        // По проектам
        if ($project_id > 0) {
            $qbMain = $qbMain->andWhere("ch.project = :project_id");
            $qbMain = $qbMain->setParameter("project_id", $project_id);
        }

        // Теги
        if (count($tag_ids) > 0) {
            $qbMain = $qbMain
                ->leftJoin("contact.tags", "contact_tags")
                ->andWhere($qbMain
                    ->expr()
                    ->in("contact_tags.id", ":tag_ids"))
                ->setParameter("tag_ids", $tag_ids);
        }

        // Период времени, за который требуется выбрать данные
        if ($period instanceof DatePeriod) {
            $qbMain = $qbMain
                ->andWhere($qbMain
                    ->expr()
                    ->between("ch.created_at", ":start_created_at", ":end_created_at"))
                ->setParameter("start_created_at", $period->getStartDate())
                ->setParameter("end_created_at", $period->getEndDate());
        }

        return $qbMain
            ->orderBy("total", "DESC") // Сортирую от большего к меньшему
            ->getQuery()
            ->enableResultCache(60)
            ->getResult(AbstractQuery::HYDRATE_ARRAY);
    }

    /**
     * Вернёт ORM\Query последних звонков.
     * Это будет полезно для построения вложенных запросов.
     * @param string $alias
     * @param array  $params
     *
     * @return ORM\Query
     */
    private function lastCallHistoryIds(string $alias, array $params = []): ORM\Query
    {
        $owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
        $creator_id = key_exists("creator_id", $params) ? (int)$params["creator_id"] : 0;
        $group_ids = key_exists("group_ids", $params) ? (array)$params["group_ids"] : [];
        $project_id = key_exists("project_id", $params) ? (int)$params["project_id"] : 0;
        $period = key_exists("period", $params) ? $params["period"] : null;

        $qb = $this->entityManager
            ->createQueryBuilder()
            ->from(Entity\ContactHistory::class, $alias)
            ->groupBy("$alias.contact");

        // В рамках временного интервала
        if ($period instanceof DatePeriod) {
            $qb = $qb->andWhere($qb
                ->expr()
                ->between("$alias.created_at", ":start_created_at", ":end_created_at"));

            $qb = $qb->setParameter("start_created_at", $period->getStartDate());
            $qb = $qb->setParameter("end_created_at", $period->getEndDate());
        }

        // Владелец
        if ($owner_id > 0) {
            $qb = $qb->andWhere("$alias.owner = :owner_id");
            $qb = $qb->setParameter("owner_id", $owner_id);
        }

        // Создатель
        if ($creator_id > 0) {
            $qb = $qb->andWhere("$alias.creator = :creator_id");
            $qb = $qb->setParameter("creator_id", $creator_id);
        }

        // Группы
        if (count($group_ids) > 0) {
            $qb = $qb
                ->leftJoin("$alias.owner", "owner")
                ->andWhere($this->entityManager
                    ->getExpressionBuilder()
                    ->in("owner.group", ":group_ids"))
                ->setParameter("group_ids", $group_ids);
        }

        // Проект
        if ($project_id > 0) {
            $qb = $qb
                ->andWhere("$alias.project = :project_id")
                ->setParameter("project_id", $project_id);
        }

        return $qb
            ->select($qb
                ->expr()
                ->max("$alias.id")
            )->getQuery();
    }
}