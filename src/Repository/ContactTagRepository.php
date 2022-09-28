<?php

namespace App\Repository;

use App\Entity\ContactTag;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ContactTag|null find($id, $lockMode = null, $lockVersion = null)
 * @method ContactTag|null findOneBy(array $criteria, array $orderBy = null)
 * @method ContactTag[]    findAll()
 * @method ContactTag[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactTagRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactTag::class);
    }

    /**
     * @param int $offset
     * @param int $count
     *
     * @return Paginator
     */
    public function findTags(string $q = '', $offset = 0, $count = 100)
    {
        $qb = $this->createQueryBuilder('t');

        if (!empty($q)) {
            $qb = $qb
                ->orWhere('t.name like :name')->setParameter('name', "%$q%");
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);
        $qb = $qb->setLifetime(24 * 3600);

        return new Paginator($qb->getQuery());
    }
}
