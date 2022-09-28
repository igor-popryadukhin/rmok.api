<?php

namespace App\Repository;

use App\DBAL\ContactCallDirectionType;
use App\Entity\ContactHistory;
use App\Entity\UserGroup;
use DatePeriod;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ContactHistory|null find($id, $lockMode = null, $lockVersion = null)
 * @method ContactHistory|null findOneBy(array $criteria, array $orderBy = null)
 * @method ContactHistory[]    findAll()
 * @method ContactHistory[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactHistoryRepository extends AbstractRepository
{
    /**
     * ContactHistoryRepository constructor.
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactHistory::class);
    }

    /**
     * Извлекает одну последнюю запись используя значение target (номер телефона, email, и.т.д.).
     *
     * @return int|mixed|string|null
     *
     * @throws NonUniqueResultException
     */
    public function findOneByTargetLast(string $target)
    {
        // Вложенный запрос
        $subQB = $this->createQueryBuilder('ch_sub');
        $subQB = $subQB->select('MAX(ch_sub.id)');
        $subQB = $subQB->andWhere('ch_sub.target = :target');

        // Основной запрос
        $mainQB = $this->createQueryBuilder('ch');
        $mainQB = $mainQB
            ->andWhere($mainQB
                ->expr()
                ->eq('ch.id', sprintf('(%s)', $subQB->getQuery()->getDQL())));

        $mainQB = $mainQB->setParameter('target', $target);

        return $mainQB
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @param string|null $direction
     * @param bool|null   $missed
     */
    public function getCallsCount(
        DatePeriod $period,
        int $project_id = 0,
        array $user_ids = [],
        int $user_group_id = 0,
        string|null $direction = null,
        bool|null $missed = null
    ): array {
        $qb = $this->createQueryBuilder('ch')
            ->select("TRIM(CONCAT_WS(' ', owner.first_name, owner.last_name, owner.middle_name)) AS user_name")
            ->addSelect('COUNT(ch.id) AS total');

        $qb = $qb->leftJoin('ch.project', 'project');
        $qb = $qb->leftJoin('ch.owner', 'owner');

        $qb = $qb->andWhere($qb->expr()->between('ch.created_at', ':period_begin', ':period_end'))
            ->setParameter('period_begin', $period->getStartDate())
            ->setParameter('period_end', $period->getEndDate());

        if ($project_id > 0) {
            $qb = $qb->andWhere('ch.project = :project_id')
                ->setParameter('project_id', $project_id);
        }

        if (count($user_ids)) {
            $qb = $qb->andWhere($qb->expr()->in('ch.owner', ':user_ids'))
                ->setParameter('user_ids', $user_ids);
        }

        if ($user_group_id > 0) {
            $qbGroups = $this->getEntityManager()->createQueryBuilder();
            $qbGroups = $qbGroups
                ->select('ug_users.id')
                ->from(UserGroup::class, 'ug')
                ->leftJoin('ug.users', 'ug_users')
                ->andWhere('ug.id = :user_group_id');

            $qb = $qb->andWhere($qb->expr()->in('ch.owner', $qbGroups->getDQL()))
                ->setParameter('user_group_id', $user_group_id);
        }

        // TODO: Call types
        if (!is_null($direction)) {
            $qb = $qb->andWhere('ch.direction = :direction')
                ->setParameter('direction', ContactCallDirectionType::convert($direction, 'db'));
        }

        // TODO: Call types
        if ($missed) {
            $qb = $qb->andWhere('ch.missed = :missed')
                ->setParameter('missed', $missed);
        }

        // Еси нет владельца
        $qb = $qb->andWhere($qb->expr()->isNotNull('ch.owner'));

        $qb = $qb->addGroupBy('owner.id');
        $qb = $qb->addOrderBy('total', 'DESC');

        return $qb->getQuery()->getArrayResult();
    }

    public function getContactHistoryByContactId(int $id, int $offset = 0, int $count = 50): Paginator
    {
        $qb = $this->createQueryBuilder('ch');
        $qb = $qb->andWhere('ch.contact = :id')->setParameter('id', $id);

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return new Paginator($qb->getQuery(), false);
    }
}
