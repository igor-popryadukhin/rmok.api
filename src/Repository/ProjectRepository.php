<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;
use InvalidArgumentException;
use Src\Classes\ObjectResult;
use Src\Entity\Project;

/**
 * @method Project|null find($id, $lockMode = null, $lockVersion = null)
 * @method Project|null findOneBy(array $criteria, array $orderBy = null)
 * @method Project[]    findAll()
 * @method Project[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ProjectRepository extends ServiceEntityRepository
{

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    /**
     * @param string $q       Строка поискового запроса. Например, "Мой проект".
     * @param int    $user_id Идентификатор пользователя, вернёт все проекты данного пользователя.
     * @param int    $offset  Смещение, необходимое для выборки определенного подмножества записей.
     * @param int    $count   Количество записей, которое необходимо получить. Максимальное значение: 100.
     *
     * @return ObjectResult
     */
    public function findProjects(string $q = "", int $user_id = 0, $offset = 0, int $count = 100)
    {
        if ($count > 100) {
            throw new InvalidArgumentException("Invalid value for argument count, maximum value: 100");
        }

        $qb = $this->createQueryBuilder("p");

        if (!empty($q)) {
            $qb = $qb
                ->orWhere("p.name like :name")->setParameter("name", "%$q%")
                ->orWhere("p.description like :description")->setParameter("description", "%$q%");
        }

        if ($user_id > 0) {
            $qb = $qb->leftJoin("p.members", "members");
            $qb = $qb->andWhere("members.id = :user_id")
                ->setParameter("user_id", $user_id);
        }

        try {
            $lastQueryCount = $qb
                ->select("count(p)")
                ->getQuery()
                ->enableResultCache(3600)
                ->getSingleScalarResult();
        } catch (NoResultException | NonUniqueResultException $e) {
            $lastQueryCount = 0;
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return new ObjectResult(
            $lastQueryCount,
            $qb->select("p")
                ->getQuery()
                ->getResult()
        );
    }

    /**
     * Поиск проектов по идентификатору пользователя
     *
     * @param int $user_id
     * @param int $offset
     * @param int $count
     *
     * @return ObjectResult
     */
    public function findByUserId(int $user_id, $offset = 0, int $count = 100): ObjectResult
    {
        $qb = $this->createQueryBuilder("p");
        $qb = $qb->leftJoin("p.members", "members");
        $qb = $qb->andWhere("members.id = :member_id")->setParameter("member_id", $user_id);

        try {
            $lastQueryCount = $qb
                ->select("count(p)")
                ->getQuery()
                ->enableResultCache(3600)
                ->getSingleScalarResult();
        } catch (NoResultException | NonUniqueResultException $e) {
            $lastQueryCount = 0;
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return new ObjectResult(
            $lastQueryCount,
            $qb->select("p")
                ->getQuery()
                ->getResult()
        );
    }
}
