<?php


namespace Src\Service;

use DatePeriod;
use Doctrine\ORM as ORM;
use Doctrine\ORM\Tools\Pagination\Paginator;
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

    /**
     * Statistic constructor.
     *
     * @param ORM\EntityManagerInterface $entityManager
     */
    public function __construct(ORM\EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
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
        $owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
        $group_id = key_exists("group_id", $params) ? (int)$params["group_id"] : 0;
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
        $contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;
        $period = key_exists("period", $params) ? $params["period"] : null;

        $qb = $this->entityManager
            ->createQueryBuilder()
            ->from(Entity\Contact::class, "c");

        $qb = $qb->leftJoin("c.last_status", "ls");
        $qb = $qb->leftJoin("ls.group", "lsg");

        $qb = $qb->select("ls.id as status_id, ls.name as status_result", "lsg.color as status_color", "COUNT(ls.id) as total");

        if ($contact_created_at instanceof DatePeriod) {
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("c.created_at", ":contact_start_created_at", ":contact_end_created_at")
                );

            $qb = $qb->setParameter("contact_start_created_at", $contact_created_at->getStartDate());
            $qb = $qb->setParameter("contact_end_created_at", $contact_created_at->getEndDate());
        }

        // Выборка в интервале
        if ($period instanceof DatePeriod) {
            $qb = $qb->andWhere($qb->expr()->between("c.last_call_at", ":start_created_at", ":end_created_at"));
            $qb = $qb->setParameter("start_created_at", $period->getStartDate());
            $qb = $qb->setParameter("end_created_at", $period->getEndDate());
        }

        if ($group_id > 0) {
            $qb = $qb->leftJoin("c.owner", "owner");
            $qb = $qb->andWhere("owner.group = :group_id");
            $qb = $qb->setParameter("group_id", $group_id);
        }

        if ($owner_id > 0) {
            $qb = $qb->andWhere("c.owner = :owner_id");
            $qb = $qb->setParameter("owner_id", $owner_id);
        }

        if ($status_id > 0) {
            $qb = $qb->andWhere("ls.id = :status_id");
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
        $owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
        $group_id = key_exists("group_id", $params) ? (int)$params["group_id"] : 0;
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
        $contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;
        $period = key_exists("period", $params) ? $params["period"] : null;

        $qb = $this->entityManager
            ->createQueryBuilder()
            ->from(Entity\Contact::class, "c");

        $qb = $qb->leftJoin("c.last_status", "ls");

        $qb = $qb->select($qb->expr()->count("c.id"));

        if ($contact_created_at instanceof DatePeriod) {
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("c.created_at", ":contact_start_created_at", ":contact_end_created_at")
                );

            $qb = $qb->setParameter("contact_start_created_at", $contact_created_at->getStartDate());
            $qb = $qb->setParameter("contact_end_created_at", $contact_created_at->getEndDate());
        }

        // Выборка в интервале
        if ($period instanceof DatePeriod) {
            $qb = $qb->andWhere($qb->expr()->between("c.last_call_at", ":start_created_at", ":end_created_at"));
            $qb = $qb->setParameter("start_created_at", $period->getStartDate());
            $qb = $qb->setParameter("end_created_at", $period->getEndDate());
        }

        if ($group_id > 0) {
            $qb = $qb->leftJoin("c.owner", "owner");
            $qb = $qb->andWhere("owner.group = :group_id");
            $qb = $qb->setParameter("group_id", $group_id);
        }

        if ($owner_id > 0) {
            $qb = $qb->andWhere("c.owner = :owner_id");
            $qb = $qb->setParameter("owner_id", $owner_id);
        }

        if ($status_id > 0) {
            $qb = $qb->andWhere("ls.id = :status_id");
            $qb = $qb->setParameter("status_id", $status_id);
        }

        $query = $qb->getQuery()->setLifetime(3600);

        return $query->getSingleScalarResult();
    }

    /**
     * Количество вызовов в разрезе дат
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
        $group_id = key_exists("group_id", $params) ? (int)$params["group_id"] : 0;
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
        $contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;
        $period = key_exists("period", $params) ? $params["period"] : null;

        $qb = $this->entityManager
            ->createQueryBuilder()
            ->from(Entity\ContactHistory::class, "ch");
        $qb = $qb->leftJoin("ch.contact", "contact");

        if ($contact_created_at instanceof DatePeriod) {
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("contact.created_at", ":contact_start_created_at", ":contact_end_created_at")
                );

            $qb = $qb->setParameter("contact_start_created_at", $contact_created_at->getStartDate());
            $qb = $qb->setParameter("contact_end_created_at", $contact_created_at->getEndDate());
        }

        // В рамках временного интервала
        if ($period instanceof DatePeriod) {
            $qb = $qb->andWhere($qb
                ->expr()
                ->between("ch.created_at", ":start_created_at", ":end_created_at"));

            $qb = $qb->setParameter("start_created_at", $period->getStartDate());
            $qb = $qb->setParameter("end_created_at", $period->getEndDate());
        }

        $qb = $qb->andWhere("ch.type = :type")
            ->setParameter("type", ContactHistoryType::convert(ContactHistoryType::CALL));

        if ($owner_id > 0) {
            $qb = $qb->andWhere("ch.owner = :owner_id");
            $qb = $qb->setParameter("owner_id", $owner_id);
        }

        if ($group_id > 0) {
            $qb = $qb->leftJoin("ch.owner", "owner");
            $qb = $qb->andWhere("owner.group = :group_id");
            $qb = $qb->setParameter("group_id", $group_id);
        }

        if ($status_id > 0) {
            $qb = $qb->andWhere("contact.last_status = :status_id");
            $qb = $qb->setParameter("status_id", $status_id);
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
        $group_id = key_exists("group_id", $params) ? (int)$params["group_id"] : 0;
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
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

        if ($group_id > 0) {
            $qbCh2 = $qbCh2->andWhere("owner2.group = :group_id");
        }

        if ($status_id > 0) {
            $qbCh2 = $qbCh2->andWhere("contact2.last_status = :status_id");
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

        if ($group_id > 0) {
            $qb = $qb->setParameter("group_id", $group_id);
        }

        if ($status_id > 0) {
            $qb = $qb->setParameter("status_id", $status_id);
        }

        foreach ($order_by as $field => $order) {
            $qb = $qb->addOrderBy($field, strtoupper($order));
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return new Paginator($qb->getQuery());
    }
}