<?php

namespace App\Repository;

use App\Entity\ContactMessenger;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ContactMessenger|null find($id, $lockMode = null, $lockVersion = null)
 * @method ContactMessenger|null findOneBy(array $criteria, array $orderBy = null)
 * @method ContactMessenger[]    findAll()
 * @method ContactMessenger[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactMessengerRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactMessenger::class);
    }
}
