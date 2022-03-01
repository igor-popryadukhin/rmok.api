<?php

namespace App\Repository;

use App\Entity\ProjectIntegrationSettings;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ProjectIntegrationSettings|null find($id, $lockMode = null, $lockVersion = null)
 * @method ProjectIntegrationSettings|null findOneBy(array $criteria, array $orderBy = null)
 * @method ProjectIntegrationSettings[]    findAll()
 * @method ProjectIntegrationSettings[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ProjectIntegrationSettingsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProjectIntegrationSettings::class);
    }


    /**
     * @param string $q
     * @param int    $offset
     * @param int    $count
     * @param int    $project_id
     *
     * @return Paginator
     */
    public function findProfiles(string $q = '', int $offset = 0, int $count = 100): Paginator
    {
        $qb = $this->createQueryBuilder('ug');

        $qb = $qb->leftJoin("ug.organization", "organization");

        if (!empty($q)) {
            $qb = $qb->andWhere("ug.name like :name")->setParameter("name", "%$q%");
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return new Paginator($qb->getQuery());
    }
}
