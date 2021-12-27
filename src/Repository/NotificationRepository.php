<?php

namespace App\Repository;

use App\Entity\Notification;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Notification|null find($id, $lockMode = null, $lockVersion = null)
 * @method Notification|null findOneBy(array $criteria, array $orderBy = null)
 * @method Notification[]    findAll()
 * @method Notification[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    /**
     * Закроет все системные уведомления.
     *
     * @param int $userId
     *
     * @return void
     */
    public function closeAll(int $userId): void
    {
        $this->createQueryBuilder("n")
            ->update()
            ->set("n.already", ":already")
            ->setParameter("already", true)
            ->andWhere("n.owner = :owner_id")
            ->setParameter("owner_id", $userId)
            ->getQuery()
            ->execute();
    }

    /*
    public function findOneBySomeField($value): ?Notification
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
