<?php

namespace App\Repository;

use App\Classes\NativePaginator;
use App\Component\Autodialer\DBAL\CallStateProgressType;
use App\DTO\AutodialerCallItem;
use App\Entity\AutodialerCall;
use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AutodialerCall|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerCall|null findOneBy(array $criteria, array $orderBy = null)
 * @method AutodialerCall[]    findAll()
 * @method AutodialerCall[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerCallRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerCall::class);
    }

    /**
     * @return \Doctrine\ORM\Tools\Pagination\Paginator
     */
    public function getAll(): Paginator
    {
        return new Paginator($this
            ->createQueryBuilder("ac")
            ->getQuery());
    }

    /**
     * @param int       $autodialerId
     * @param bool|null $onlyCallers
     * @param int       $offset
     * @param int       $limit
     *
     * @return \App\Classes\NativePaginator
     */
    public function fetch(
        int $autodialerId,
        bool|null $onlyCallers = null,
        int $offset = 0,
        int $limit = 50,
    ): NativePaginator
    {
        $paramsCollection = new ArrayCollection();
        $whereCollection = [];

        //<editor-fold desc="Параметры для выполнения запроса.">

        //<editor-fold desc="Фильтрация по автодозвону">
        $whereCollection[] = "ac.autodialer_id = :autodialer_id";
        $paramsCollection->add(new Parameter("autodialer_id", $autodialerId, "integer"));
        //</editor-fold>

        //<editor-fold desc="Только звонящие">
        if (!is_null($onlyCallers)) {
            $whereCollection[] = "ac.is_calling = :is_calling";
            $paramsCollection->add(new Parameter("is_calling", $onlyCallers, "boolean"));
        }
        //</editor-fold>

        //<editor-fold desc="Лимит/офсет">
        $paramsCollection->add(new Parameter("offset", $offset, "integer"));
        $paramsCollection->add(new Parameter("limit", $limit, "integer"));
        //</editor-fold>

        //</editor-fold>

        $where = "";
        if (count($whereCollection) > 0) {
            $where = join(" AND ", $whereCollection);
        }

        $fields = [
            "id" => "ac.id as id",
            "priority" => "ac.priority as priority",
            "progress" => "ac.progress as progress",
            "attempts_left" => "ac.attempts_left as attempts_left",
            "is_calling" => "ac.is_calling as is_calling",

            // Контакт
            "contact_id" => "c.id as contact_id",
            "contact_name" => "TRIM(CONCAT_WS(' ', c.last_name, c.first_name, c.middle_name)) as contact_name",
            "contact_tz" => "tz.name as contact_tz",

            // Статус
            "status_id" => "s.id as status_id",
            "status_name" => "s.name as status_name",
            "status_color" => "sg.color as status_color",

            "last_call_at" => "ac.last_call_at as last_call_at",
            "next_call_in_at" => "ac.next_call_in_at as next_call_in_at",
            "created_at" => "ac.created_at as created_at",
            // Результат
            "external_status" => "ac.last_external_status as external_status", //"ac.external_status as external_status",
            "internal_status" => "ac.last_internal_status as internal_status"//"ac.external_status as internal_status",
        ];

        $types = [
            "id" => "integer",
            "priority" => "integer",
            "status_id" => "integer",
            "contact_id" => "integer",
            "contact_name" => "string",
            "progress" => "call_state_progress",
            "attempts_left" => "integer",
            "is_calling" => "boolean",
            "created_at" => "datetime",
            "last_call_at" => "datetime",
            "next_call_in_at" => "datetime",
            "internal_status" => "dial_status",
            "external_status" => "dial_status",
        ];

        //<editor-fold desc="SQL запрос">
        $select = join(",", $fields);
        $sql ="SELECT 
            $select 
         FROM autodialers_calls ac
            LEFT JOIN contacts c ON ac.contact_id = c.id 
            LEFT JOIN time_zones tz ON tz.id = c.timezone_id 
            LEFT JOIN statuses s ON s.id = c.last_status_id
            LEFT JOIN statuses_groups sg ON sg.id = s.group_id
         WHERE $where 
         ORDER BY ac.created_at DESC 
         LIMIT :offset, :limit
         ";
        //</editor-fold>

        $rsm = new ResultSetMapping();

        $index = 0;
        foreach ($fields as $field => $value) {
            $rsm->newObjectMappings[$field] = [
                "fieldName" => $field,
                "argIndex" => $index++,
                "className" => AutodialerCallItem::class,
                "objIndex" => 0
            ];
            $rsm->scalarMappings[$field] = $value;
            $rsm->typeMappings[$field] = $types[$field] ?? "string";
        }

        $nq = $this->getEntityManager()
            ->createNativeQuery($sql, $rsm)
            ->setParameters($paramsCollection);

        return new NativePaginator($nq);
    }

    /**
     * @param int $limit Устанавливает максимальное количество результатов для получения («предел»).
     *
     * @return iterable<AutodialerCall>
     */
    public function contactIterator(
        int $autodialerId,
        ?DateTime $next_call_in_at = null
    ): iterable
    {
        $qb = $this->createQueryBuilder("ac")
            ->leftJoin("ac.autodialer", "autodialer")
            ->leftJoin("ac.contact", "contact")
            ->leftJoin("contact.timezone", "contact_timezone");

        $qb = $qb->andWhere($qb->expr()->in("ac.progress", ":progress") )
            ->setParameter("progress", [
                CallStateProgressType::convertToInt(CallStateProgressType::INIT),
                CallStateProgressType::convertToInt(CallStateProgressType::PROCESS),
            ]);

        // Все записи у которых остались попытки.
        $qb = $qb->andWhere("ac.attempts_left > 0");

        // Все записи автодозвона.
        $qb = $qb->andWhere("ac.autodialer = :autodialer_id")
            ->setParameter("autodialer_id", $autodialerId);

        // Все записи по которым в данный момент не совершается вызов.
        $qb = $qb->andWhere("ac.is_calling = :is_calling")
            ->setParameter("is_calling", false);

        // Все записи по запланированному времени или позже
        if ($next_call_in_at instanceof DateTime) {
            $qb = $qb
                ->andWhere("ac.next_call_in_at < :next_call_in_at or ac.next_call_in_at is null")
                ->setParameter("next_call_in_at", $next_call_in_at);
        }

        // Самые поздние
        $qb = $qb->orderBy("contact_timezone.offset_summer", "DESC");

        // $qb = $qb->setMaxResults($limit);

        return $qb->getQuery()->toIterable();
    }

    /**
     * @param \Doctrine\Common\Collections\Criteria $criteria
     *
     * @return iterable<AutodialerCall>
     * @throws \Doctrine\ORM\Query\QueryException
     */
    public function toIterable(Criteria $criteria): iterable
    {
        return $this
            ->createQueryBuilder("ac")
            ->addCriteria($criteria)
            ->getQuery()
            ->disableResultCache()
            ->toIterable();
    }
}
