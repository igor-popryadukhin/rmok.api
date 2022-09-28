<?php

namespace App\Repository;

use App\Entity\ContactLastAction;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ContactLastAction|null find($id, $lockMode = null, $lockVersion = null)
 * @method ContactLastAction|null findOneBy(array $criteria, array $orderBy = null)
 * @method ContactLastAction[]    findAll()
 * @method ContactLastAction[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactLastActionRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactLastAction::class);
    }
}
