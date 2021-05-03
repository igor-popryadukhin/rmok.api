<?php

namespace Src\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;
use Src\Entity\OrganizationTag;

/**
 * @method OrganizationTag|null find($id, $lockMode = null, $lockVersion = null)
 * @method OrganizationTag|null findOneBy(array $criteria, array $orderBy = null)
 * @method OrganizationTag[]    findAll()
 * @method OrganizationTag[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OrganizationTagRepository extends ServiceEntityRepository
{
    private int $lastQueryCount = 0;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OrganizationTag::class);
    }

    /**
     * @param string $q
     * @param array  $tags
     * @param int    $offset
     * @param int    $count
     *
     * @return int|mixed|string
     */
    public function findOrganizations(string $q = '', array $tags = [], int $offset = 0, int $count = 100)
    {
        $qb = $this->createQueryBuilder('o');

        if (!empty($q)) {
            $qb
                ->orWhere("o.name like :name")->setParameter("name", "%$q%")
                ->orWhere("o.sphere_activity like :sphere_activity")
                ->setParameter("sphere_activity", "%$q%");
        }

        if (!empty($tags)) {
            // Search using tags
            $qb = $qb->leftJoin("o.tags", "tags");
            foreach ($tags as $index => $tag) {
                $key = sprintf("tag_name_%s", $index);
                $qb->andWhere("tags.name = :$key")
                    ->setParameter($key, $tag);
            }
        }

        try {
            $this->lastQueryCount = $qb
                ->select("count(o)")
                ->getQuery()
                ->enableResultCache(3600)
                ->getSingleScalarResult();
        } catch (NoResultException $e) {
            $this->lastQueryCount = 0;
        } catch (NonUniqueResultException $e) {
            $this->lastQueryCount = 0;
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return $qb->select("o")
            ->getQuery()
            ->getResult();
    }

    /**
     * @return int
     */
    public function getLastQueryCount(): int
    {
        return $this->lastQueryCount;
    }
}
