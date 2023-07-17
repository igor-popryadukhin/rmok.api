<?php

namespace App\Repository;

use App\Entity\AutodialerJournal;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AutodialerJournal|null find($id, $lockMode = null, $lockVersion = null)
 * @method AutodialerJournal|null findOneBy(array $criteria, array $orderBy = null)
 * @method AutodialerJournal[]    findAll()
 * @method AutodialerJournal[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerLogsRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutodialerJournal::class);
    }

    public function getAll(): Paginator
    {
        return new Paginator($this
            ->createQueryBuilder('al')
            ->getQuery());
    }
}
