<?php

namespace App\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use App\Classes\ObjectResult;
use App\Entity\UserGroup;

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
     * @param array $params
     *
     * @return Paginator
     */
    public function findGroups(array $params = []): Paginator
    {
        $q = $params["q"] ?? "";
        $offset = $params["offset"] ?? 0;
        $count = $params["count"] ?? 50;

        $qb = $this->createQueryBuilder('ug');

        if (!empty($q)) {
            $qb = $qb->andWhere("ug.name like :name")->setParameter("name", "%$q%");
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
