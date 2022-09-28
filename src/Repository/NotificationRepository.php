<?php

namespace App\Repository;

use App\Entity\Notification;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Notification|null find($id, $lockMode = null, $lockVersion = null)
 * @method Notification|null findOneBy(array $criteria, array $orderBy = null)
 * @method Notification[]    findAll()
 * @method Notification[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class NotificationRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    /**
     * Закроет все системные уведомления.
     */
    public function closeAll(int $userId): void
    {
        $this->createQueryBuilder('n')
            ->update()
            ->set('n.already', ':already')
            ->setParameter('already', true)
            ->andWhere('n.owner = :owner_id')
            ->setParameter('owner_id', $userId)
            ->getQuery()
            ->execute();
    }
}
