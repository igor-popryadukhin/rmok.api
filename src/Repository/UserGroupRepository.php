<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use Src\Classes\ObjectResult;
use Src\Entity\UserGroup;

/**
 * @method UserGroup|null find($id, $lockMode = null, $lockVersion = null)
 * @method UserGroup|null findOneBy(array $criteria, array $orderBy = null)
 * @method UserGroup[]    findAll()
 * @method UserGroup[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserGroupRepository extends ServiceEntityRepository
{
    /**
     * @var int|mixed|string
     */
    private $lastQueryCount;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserGroup::class);
    }

    /**
     * @param string $q
     * @param int    $offset
     * @param int    $count
     * @param int    $project_id
     *
     * @return Paginator
     */
    public function findGroups(string $q = '', int $offset = 0, int $count = 100, $project_id = 0): Paginator
    {
        $qb = $this->createQueryBuilder('ug');

        $qb = $qb->leftJoin("ug.organization", "organization");

        if (!empty($q)) {
            $qb = $qb->andWhere("ug.name like :name")->setParameter("name", "%$q%");
        }

        if ($project_id > 0) {
            $qb = $qb->leftJoin("ug.users", "users");
            $qb = $qb->andWhere($qb->expr()->isNotNull("users.group"))
                ->andWhere("users.project = :project_id")
                ->setParameter("project_id", $project_id)
                ->groupBy("users.group");
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return new Paginator($qb->getQuery());
    }

    /**
     * Поиск строго по идентификаторам
     *
     * @param array $ids Действительные идентификаторы пользователя
     *
     * @return ObjectResult
     */
    public function findByIds(array $ids)
    {
        $qb = $this->createQueryBuilder("ug");

        $qb = $qb->andWhere($qb->expr()->in("ug.id", ":ids"))
            ->setParameter("ids", $ids);

        $qb = $qb->addOrderBy("ug.name", "ASC");

        return new ObjectResult(count($qb->getQuery()->getResult()), $qb->getQuery()->getResult());
    }

    /**
     * @return int|mixed|string
     */
    public function getLastQueryCount()
    {
        return $this->lastQueryCount;
    }
}
