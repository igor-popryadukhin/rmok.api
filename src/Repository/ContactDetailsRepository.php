<?php

namespace App\Repository;

use App\Entity\ContactDetails;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ContactDetails|null find($id, $lockMode = null, $lockVersion = null)
 * @method ContactDetails|null findOneBy(array $criteria, array $orderBy = null)
 * @method ContactDetails[]    findAll()
 * @method ContactDetails[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactDetailsRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactDetails::class);
    }
}
