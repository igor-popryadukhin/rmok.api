<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use Src\Entity\Log;

/**
 * @method Log|null find($id, $lockMode = null, $lockVersion = null)
 * @method Log|null findOneBy(array $criteria, array $orderBy = null)
 * @method Log[]    findAll()
 * @method Log[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class LogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Log::class);
    }


    /**
     * @param string $action
     * @param array  $params
     * @param int    $offset
     * @param int    $count
     *
     * @return Paginator
     */
    public function findByActionAndDetails(string $action = "", array $params = [], $offset = 0, $count = 100): Paginator
    {
        $qb = $this->createQueryBuilder("t");

        if (!empty($action)) {
            $qb = $qb
                ->orWhere("t.action = :type")->setParameter("type", $action);
        }
        if (!empty($params)) {
            foreach ($params as $key => $value) {
                $qb = $qb
                    ->andWhere("JSON_EXTRACT(t.context, '$.{$key}') = :{$key}")
                    ->setParameter("{$key}", $value);
            }
        }

        $qb = $qb->orderBy("t.id", "DESC");
        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);
        $qb = $qb->setLifetime(24 * 3600);

        return new Paginator($qb->getQuery());
    }
}
