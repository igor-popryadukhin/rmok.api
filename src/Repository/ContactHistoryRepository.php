<?php

namespace App\Repository;

use App\DBAL\ContactCallDirectionType;
use App\Entity\ContactHistory;
use App\Entity\UserGroup;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\Query\Parameter;
use Doctrine\Persistence\ManagerRegistry;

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
     * @param \DatePeriod $period
     * @param int         $project_id
     * @param array       $user_ids
     * @param int         $user_group_id
     * @param string|null $direction
     * @param bool|null   $missed
     *
     * @return array
     */
    public function getCallsCount(
        \DatePeriod $period,
        int         $project_id = 0,
        array       $user_ids = [],
        int         $user_group_id = 0,
        string|null $direction = null,
        bool|null   $missed = null
    ): array
    {
        $qb = $this->createQueryBuilder("ch")
            ->select("TRIM(CONCAT_WS(' ', owner.first_name, owner.last_name, owner.middle_name)) AS user_name")
            ->addSelect("COUNT(ch.id) AS total");

        $qb = $qb->leftJoin("ch.project", "project");
        $qb = $qb->leftJoin("ch.owner", "owner");

        $qb = $qb->andWhere($qb->expr()->between("ch.created_at", ":period_begin", ":period_end"))
            ->setParameter("period_begin", $period->getStartDate())
            ->setParameter("period_end", $period->getEndDate());

        if ($project_id > 0) {
            $qb = $qb->andWhere("ch.project = :project_id")
                ->setParameter("project_id", $project_id);
        }

        if (count($user_ids)) {
            $qb = $qb->andWhere($qb->expr()->in("ch.owner", ":user_ids"))
                ->setParameter("user_ids", $user_ids);
        }

        if ($user_group_id > 0) {
            $qbGroups = $this->getEntityManager()->createQueryBuilder();
            $qbGroups = $qbGroups
                ->select("ug_users.id")
                ->from(UserGroup::class, "ug")
                ->leftJoin("ug.users", "ug_users")
                ->andWhere("ug.id = :user_group_id");

            $qb = $qb->andWhere($qb->expr()->in("ch.owner", $qbGroups->getDQL()))
                ->setParameter("user_group_id", $user_group_id);
        }

        // TODO: Call types
        if (!is_null($direction)) {
            $qb = $qb->andWhere("ch.direction = :direction")
                ->setParameter("direction", ContactCallDirectionType::convert($direction, "db"));
        }

        // TODO: Call types
        if ($missed) {
            $qb = $qb->andWhere("ch.missed = :missed")
                ->setParameter("missed", $missed);
        }

        // Еси нет владельца
        $qb = $qb->andWhere($qb->expr()->isNotNull("ch.owner"));

        $qb = $qb->addGroupBy("owner.id");
        $qb = $qb->addOrderBy("total", "DESC");


        return $qb->getQuery()->getArrayResult();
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
