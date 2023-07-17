<?php

namespace App\Repository;

use App\Entity\ProjectIntegrationSettings;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ProjectIntegrationSettings|null find($id, $lockMode = null, $lockVersion = null)
 * @method ProjectIntegrationSettings|null findOneBy(array $criteria, array $orderBy = null)
 * @method ProjectIntegrationSettings[]    findAll()
 * @method ProjectIntegrationSettings[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ProjectIntegrationSettingsRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProjectIntegrationSettings::class);
    }

    /**
     * @param int $project_id
     */
    public function findProfiles(string $q = '', int $offset = 0, int $count = 100): Paginator
    {
        $qb = $this->createQueryBuilder('ug');

        $qb = $qb->leftJoin('ug.organization', 'organization');

        if (!empty($q)) {
            $qb = $qb->andWhere('ug.name like :name')->setParameter('name', "%$q%");
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return new Paginator($qb->getQuery());
    }
}
