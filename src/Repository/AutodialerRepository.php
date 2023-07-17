<?php

namespace App\Repository;

use App\Entity\Autodialer;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Autodialer|null find($id, $lockMode = null, $lockVersion = null)
 * @method Autodialer|null findOneBy(array $criteria, array $orderBy = null)
 * @method Autodialer[]    findAll()
 * @method Autodialer[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AutodialerRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Autodialer::class);
    }

    public function fetch(
        string $q = '',
        int $offset = 0,
        int $count = 50,
    ): Paginator {
        $qb = $this
            ->createQueryBuilder('ad')
            ->leftJoin('ad.project', 'ad_project');

        $qb = $qb->select('ad.id');
        $qb = $qb->addSelect('ad.name');
        $qb = $qb->addSelect('ad.description');
        $qb = $qb->addSelect('ad.status');
        $qb = $qb->addSelect('ad.mode');
        $qb = $qb->addSelect('ad.contacts_count');
        $qb = $qb->addSelect('ad.completed_cases_percentage');
        $qb = $qb->addSelect('ad.call_count');
        $qb = $qb->addSelect('ad_project.id as project_id');
        $qb = $qb->addSelect('ad_project.name as project_name');

        if (!empty($q)) {
            $qb = $qb->andWhere('ad.name like :name')->setParameter('name', "%$q%");
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return (new Paginator($qb))->setUseOutputWalkers(false);
    }

    public function getAll(): Paginator
    {
        return new Paginator($this
            ->createQueryBuilder('ad')
            ->getQuery());
    }
}
