<?php

namespace App\Repository;

use DatePeriod;
use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use App\Classes\DateRange;
use App\Classes\ObjectResult;
use App\DBAL\ContactHistoryType;
use App\Entity\Contact;
use App\Entity\ContactHistory;

/**
 * @method ContactHistory|null find($id, $lockMode = null, $lockVersion = null)
 * @method ContactHistory|null findOneBy(array $criteria, array $orderBy = null)
 * @method ContactHistory[]    findAll()
 * @method ContactHistory[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactHistoryRepository extends ServiceEntityRepository
{
    private int $lastQueryCount = 0;

    /**
     * ContactHistoryRepository constructor.
     *
     * @param ManagerRegistry $registry
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactHistory::class);
    }

    /**
     * Дата и время последнего вызова указанного пользователя.
     *
     * @param int $owner_id
     *
     * @return \DateTime|null
     */
    public function lastCallAt (int $owner_id): ?DateTime
    {
        $qb = $this->createQueryBuilder("ch")
            // Вернуть дату и время последнего вызова.
            ->select("IF (ch.call_start_time IS NOT NULL, ch.call_start_time, ch.created_at)");

        $qb = $qb->andWhere("ch.owner = :owner_id")
            ->setParameter("owner_id", $owner_id);

        $qb = $qb->orderBy("ch.id", "DESC");
        $qb = $qb->setMaxResults(1);


        try {
            return $qb->getQuery()->getSingleScalarResult();
        } catch (NoResultException|NonUniqueResultException $ignore) {
            return null;
        }
    }


    /**
     * @param int    $contact_id
     * @param string $type
     * @param int    $offset
     * @param int    $count
     *
     * @return ObjectResult
     */
    public function findByContactId(int $contact_id, $type = null, int $offset = 0, int $count = 100): ObjectResult
    {
        $qb = $this->createQueryBuilder("ch");
        $qb = $qb->leftJoin("ch.contact", "contact")->addSelect("contact");

        $qb->andWhere("ch.contact = :contact_id")
            ->setParameter("contact_id", $contact_id);

        if ($type) {
            $qb->andWhere("ch.type = :type")->setParameter("type", $type);
        }

        try {
            $lastQueryCount = $qb
                ->select("count(ch)")
                ->getQuery()
                ->enableResultCache(3600)
                ->getSingleScalarResult();
        } catch (NoResultException $e) {
            $this->lastQueryCount = 0;
        } catch (NonUniqueResultException $e) {
            $lastQueryCount = 0;
        }

        $qb = $qb->addOrderBy("ch.created_at", "DESC");
        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return new ObjectResult(
            $lastQueryCount,
            $qb->select("ch")
                ->getQuery()
                ->getResult());
    }

    /**
     * Поиск последних совершённых звонков в разрезе дат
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
     * @param array $params параметры запроса.
     *
     * @return Paginator
     *                                            результат выборки.
     */
    public function findLastCallByDateRange(array $params = []): Paginator
    {
        $owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
        $group_id = key_exists("group_id", $params) ? (int)$params["group_id"] : 0;
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
        $contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;
        $period = key_exists("period", $params) ? $params["period"] : null;
        $order_by = key_exists("order_by", $params) ? (array)$params["order_by"] : [];
        $offset = key_exists("offset", $params) ? (int)$params["offset"] : 0;
        $count = key_exists("count", $params) ? (int)$params["count"] : 100;

        $qbMain = $this->createQueryBuilder("ch");
        $qbMain = $qbMain->leftJoin("ch.contact", "contact");

        // Под запрос для выборки последних записей истории
        // Группируется по контакту
        // Условие выборки в рамках диапазона дат
        $qbCh2 = $this->createQueryBuilder("ch2");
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

        // Основной запроса
        $qbMain = $qbMain->andWhere($qbMain->expr()->in("ch.id", $qbCh2->getQuery()->getDQL()));

        $qbMain = $qbMain->setParameter("type", ContactHistoryType::convert(ContactHistoryType::CALL));

        if ($period instanceof DatePeriod) {
            $qbMain = $qbMain->setParameter("start_created_at", $period->getStartDate());
            $qbMain = $qbMain->setParameter("end_created_at", $period->getEndDate());
        }

        // По дате создания контакта
        if ($contact_created_at instanceof DatePeriod) {
            $qbMain = $qbMain->setParameter("contact_start_created_at", $contact_created_at->getStartDate());
            $qbMain = $qbMain->setParameter("contact_end_created_at", $contact_created_at->getEndDate());
        }

        if ($owner_id > 0) {
            $qbMain = $qbMain->setParameter("owner_id", $owner_id);
        }

        if ($group_id > 0) {
            $qbMain = $qbMain->setParameter("group_id", $group_id);
        }

        if ($status_id > 0) {
            $qbMain = $qbMain->setParameter("status_id", $status_id);
        }

        // Не берём во внимание записи с неопределённым статусом.
        // $qbMain = $qbMain->andWhere($qbMain->expr()->isNotNull("ch.status_result"));

        foreach ($order_by as $field => $order) {
            $qbMain = $qbMain->addOrderBy($field, strtoupper($order));
        }

        $qbMain = $qbMain->setFirstResult($offset);
        $qbMain = $qbMain->setMaxResults($count);

        return new Paginator($qbMain->getQuery());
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
        $order_by = key_exists("order_by", $params) ? (array)$params["order_by"] : [];
        $offset = key_exists("offset", $params) ? (int)$params["offset"] : 0;
        $count = key_exists("count", $params) ? (int)$params["count"] : 0;

        $qbMain = $this->createQueryBuilder("ch");
        $qbMain = $qbMain->addSelect('TIMEDIFF(ch.call_end_time, ch.call_start_time) AS HIDDEN call_duration_cmp');
        $qbMain = $qbMain->addSelect('TIMEDIFF(ch.session_end_time, ch.session_start_time) AS HIDDEN session_duration_cmp');

        $qbMain = $qbMain->distinct();
        $qbMain = $qbMain->leftJoin("ch.contact", "contact")->addSelect("contact");
        $qbMain = $qbMain->leftJoin("ch.owner", "owner")->addSelect("owner");
        $qbMain = $qbMain->leftJoin("ch.status", "status")->addSelect('status');
        $qbMain = $qbMain->leftJoin("ch.creator", "creator")->addSelect('creator');

        if (count($group_ids) > 0) {
            $qbMain = $qbMain
                ->andWhere($qbMain
                    ->expr()
                    ->in("ch.user_group", ":group_ids"));
            $qbMain = $qbMain->setParameter("group_ids", $group_ids);
        }

        if ($owner_id > 0) {
            $qbMain = $qbMain->andWhere("owner.id = :owner_id");
            $qbMain = $qbMain->setParameter("owner_id", $owner_id);
        }

        // Создатель исторической записи
        if ($creator_id > 0) {
            $qbMain = $qbMain->andWhere("ch.creator = :creator_id");
            $qbMain = $qbMain->setParameter("creator_id", $creator_id);
        }

        // Статус
        if ($status_id > 0) {
            $qbMain = $qbMain->andWhere("ch.status = :status_id");
            $qbMain = $qbMain->setParameter("status_id", $status_id);
        }

        // Проект
        if ($project_id > 0) {
            $qbMain = $qbMain->andWhere("ch.project = :project_id");
            $qbMain = $qbMain->setParameter("project_id", $project_id);
        }

        // Основной запроса
        $qbMain = $qbMain
            ->andWhere("ch.type = :type")
            ->setParameter("type", ContactHistoryType::convert(ContactHistoryType::CALL));

        if ($period instanceof DatePeriod) {
            $qbMain = $qbMain->andWhere($qbMain
                ->expr()
                ->between("ch.created_at", ":start_created_at", ":end_created_at"))
                ->setParameter("start_created_at", $period->getStartDate())
                ->setParameter("end_created_at", $period->getEndDate());
        }

        // Когда контакт был создан
        if ($contact_created_at instanceof DatePeriod) {
            $qbMain = $qbMain->andWhere($qbMain
                ->expr()
                ->between("contact.created_at", ":start_contact_created_at", ":end_contact_created_at"))
                ->setParameter("start_contact_created_at", $contact_created_at->getStartDate())
                ->setParameter("end_contact_created_at", $contact_created_at->getEndDate());
        }

        // Не берём во внимание записи с неопределённым статусом.
        $qbMain = $qbMain->andWhere($qbMain->expr()->isNotNull("ch.status_result"));

        foreach ($order_by as $field => $order) {
            $qbMain = $qbMain->addOrderBy($field, strtoupper($order));
        }

        $qbMain = $qbMain->setFirstResult($offset);
        $qbMain = $qbMain->setMaxResults($count);

        return new Paginator($qbMain->getQuery());
    }


    /**
     * Количество вызовов в разрезе дат
     *
     * @param array $params
     *
     * @return int                                Возвращает количество совершённых звонков
     */
    public function totalCalls(array $params = []): int
    {
        $owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
        $group_id = key_exists("group_id", $params) ? (int)$params["group_id"] : 0;
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
        $contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;
        $period = key_exists("period", $params) ? $params["period"] : null;

        $qb = $this->createQueryBuilder("ch");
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

        // $qb = $qb->andWhere($qb->expr()->isNotNull("ch.status_result"));

        return (int)$qb
            ->select($qb->expr()->countDistinct("ch.id"))
            ->getQuery()
            ->setLifetime(3600)
            ->getSingleScalarResult();
    }

    /**
     * Вернет общее количество прозвоненных клиентов.
     *
     * @param array $params
     *
     * @return int
     * @throws NoResultException
     * @throws NonUniqueResultException
     */
    public function totalCallClients(array $params = []): int
    {
        $owner_id = key_exists("owner_id", $params) ? (int)$params["owner_id"] : 0;
        $group_id = key_exists("group_id", $params) ? (int)$params["group_id"] : 0;
        $status_id = key_exists("status_id", $params) ? (int)$params["status_id"] : 0;
        $contact_created_at = key_exists("contact_created_at", $params) ? $params["contact_created_at"] : null;
        $period = key_exists("period", $params) ? $params["period"] : null;

        $this->_em->getFilters()->disable("contact_is_deleted");

        $qb = $this->createQueryBuilder("ch")
            ->leftJoin("ch.contact", "ch_contact")
            ->leftJoin("ch.owner", "ch_owner");

        if ($owner_id > 0) {
            $qb->andWhere("ch.owner = :owner_id")->setParameter("owner_id", $owner_id);
        }

        if ($group_id > 0) {
            $qb->andWhere("ch_owner.group = :group_id")->setParameter("group_id", $group_id);
        }

        if ($status_id > 0) {
            $qb->andWhere("ch_contact.last_status = :status_id")->setParameter("status_id", $status_id);
        }

        if ($contact_created_at instanceof DatePeriod) {
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("ch_contact.created_at", ":contact_start_created_at", ":contact_end_created_at")
                );

            $qb = $qb->setParameter("contact_start_created_at", $contact_created_at->getStartDate());
            $qb = $qb->setParameter("contact_end_created_at", $contact_created_at->getEndDate());
        }

        if ($period instanceof DatePeriod) {
            $qb = $qb
                ->andWhere($qb
                    ->expr()
                    ->between("ch.created_at", ":start_created_at", ":end_created_at")
                );

            $qb = $qb->setParameter("start_created_at", $period->getStartDate());
            $qb = $qb->setParameter("end_created_at", $period->getEndDate());
        }

        return $qb
            ->select($qb->expr()->countDistinct("ch_contact"))
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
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

        $qb = $this->_em->createQueryBuilder()->from(Contact::class, "c");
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
            $qb = $qb->andWhere("ch.owner = :owner_id");
            $qb = $qb->setParameter("owner_id", $owner_id);
        }

        if ($status_id > 0) {
            $qb = $qb->andWhere("ls.id = :status_id");
            $qb = $qb->setParameter("status_id", $status_id);
        }

        $qb = $qb->addGroupBy("ls.id");

        $query = $qb->getQuery()->setLifetime(3600);

        return $query->getArrayResult();
    }

    /**
     * Извлекает одну последнюю запись используя значение target (номер телефона, email, и.т.д.)
     *
     * @param string $target
     *
     * @return int|mixed|string|null
     * @throws NonUniqueResultException
     */
    public function findOneByTargetLast(string $target)
    {
        // Вложенный запрос
        $subQB = $this->createQueryBuilder("ch_sub");
        $subQB = $subQB->select("MAX(ch_sub.id)");
        $subQB = $subQB->andWhere("ch_sub.target = :target");

        // Основной запрос
        $mainQB = $this->createQueryBuilder("ch");
        $mainQB = $mainQB
            ->andWhere($mainQB
                ->expr()
                ->eq("ch.id", sprintf("(%s)", $subQB->getQuery()->getDQL())));

        $mainQB = $mainQB->setParameter("target", $target);

        return $mainQB
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Отчет по количеству вызовов
     *
     * @param array          $user_ids  Идентификаторы пользователей для выражения <code>IN (1,2,3,4,...)</code>
     * @param array          $group_ids Идентификаторы групп пользователей для выражения <code>IN (1,2,3,4,...)</code>
     * @param array          $tag_ids
     * @param DateRange|null $dateRange
     *
     * @return array|int|string
     */
    public function callCount(
        array $user_ids = [],
        array $group_ids = [],
        array $tag_ids = [],
        ?DateRange $dateRange = null
    )
    {

        $qbMain = $this->createQueryBuilder("ch")
            ->leftJoin("ch.contact", "contact")
            ->leftJoin("ch.owner", "owner")
            // Группирую по пользователям
            ->addGroupBy("owner.id")
            // select очистит предыдущий
            ->select("owner.id")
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
                    ->in("ch.user_group", ":target_groups"))
                ->setParameter("target_groups", $group_ids);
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
        if ($dateRange instanceof DateRange) {
            $qbMain = $qbMain
                ->andWhere($qbMain
                    ->expr()
                    ->between("ch.created_at", ":start_created_at", ":end_created_at"))
                ->setParameter("start_created_at", $dateRange->getStart())
                ->setParameter("end_created_at", $dateRange->getEnd());
        }

        if (count($user_ids) === 0 and count($group_ids) === 0 and $dateRange === null) {
            $qbMain = $qbMain->setMaxResults(10);
        }

        return $qbMain
            ->orderBy("total", "DESC") // Сортирую от большего к меньшему
            ->getQuery()
            ->enableResultCache(60)
            ->getResult(AbstractQuery::HYDRATE_ARRAY);
    }

    /**
     * @return int
     */
    public function getLastQueryCount(): int
    {
        return $this->lastQueryCount;
    }

    /**
     * @param int $contact_id   Идентификатор контакта.
     * @param int $old_owner_id Идентификатор текущего владельца контакта.
     * @param int $new_owner_id Идентификатор нового владельца контакта.
     *
     * @return int|mixed|string
     */
    public function transferToUser(int $contact_id, int $old_owner_id, int $new_owner_id)
    {
        $qb = $this->createQueryBuilder("ch");

        return $qb
            ->update()
            ->set("ch.owner", ":new_owner_id")
            ->andWhere("ch.contact = :contact_id")
            ->andWhere("ch.owner = :old_owner_id")
            ->getQuery()
            ->execute(new ArrayCollection([
                new Parameter("contact_id", $contact_id, gettype($contact_id)),
                new Parameter("old_owner_id", $old_owner_id, gettype($old_owner_id)),
                new Parameter("new_owner_id", $new_owner_id, gettype($new_owner_id))
            ]));
    }
}
