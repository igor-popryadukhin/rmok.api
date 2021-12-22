<?php

namespace App\Repository;

use App\Component\Autodialer\DBAL\CallStateProgressType;
use App\Entity\AutodialerCall;
use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\Criteria;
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
     * @param int $limit Устанавливает максимальное количество результатов для получения («предел»).
     *
     * @return iterable<AutodialerCall>
     */
    public function contactIterator(
        int $autodialerId,
        int $limit,
        ?DateTime $next_call_in_at = null
    ): iterable
    {
        $qb = $this->createQueryBuilder("ac")
            ->leftJoin("ac.autodialer", "autodialer")
            ->leftJoin("ac.contact", "contact");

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

        $qb = $qb->setMaxResults($limit);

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
