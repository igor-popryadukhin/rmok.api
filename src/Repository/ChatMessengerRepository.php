<?php

namespace App\Repository;

use App\Entity\ChatMessenger;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ChatMessenger|null find($id, $lockMode = null, $lockVersion = null)
 * @method ChatMessenger|null findOneBy(array $criteria, array $orderBy = null)
 * @method ChatMessenger[]    findAll()
 * @method ChatMessenger[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ChatMessengerRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ChatMessenger::class);
    }
}
