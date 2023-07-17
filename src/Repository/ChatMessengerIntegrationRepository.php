<?php

namespace App\Repository;

use App\Entity\ChatMessengerIntegration;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ChatMessengerIntegration|null find($id, $lockMode = null, $lockVersion = null)
 * @method ChatMessengerIntegration|null findOneBy(array $criteria, array $orderBy = null)
 * @method ChatMessengerIntegration[]    findAll()
 * @method ChatMessengerIntegration[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ChatMessengerIntegrationRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ChatMessengerIntegration::class);
    }
}
