<?php

namespace App\Repository;

use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\ContactsQueue;

/**
 * @method ContactsQueue|null find($id, $lockMode = null, $lockVersion = null)
 * @method ContactsQueue|null findOneBy(array $criteria, array $orderBy = null)
 * @method ContactsQueue[]    findAll()
 * @method ContactsQueue[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactsQueueRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactsQueue::class);
    }

    /**
     * @param int $project_id Идентификатор проекта
     * @param int $owner_id Идентификатор владельца
     * @param int $offset Смещение для выборки подмножеств
     * @param int $count Количество возвращаемых элементов
     *
     * @return \Doctrine\ORM\Tools\Pagination\Paginator
     */
    public function fetch(
        int $project_id = 0,
        int $owner_id = 0,
        int $offset = 0,
        int $count = 50
    ): Paginator
    {
        $qb = $this
            ->createQueryBuilder("cq")
            ->select("NEW App\DTO\ContactItemQueueDTO(
                contact.id,
                TRIM(CONCAT_WS(' ', contact.last_name, contact.first_name, contact.middle_name)),
                last_status.id,
                last_status.name,
                last_status_group.color,
                contact.timezone,
                contact.last_call_at,
                contact.created_at,
                contact.region,
                contact.city,
                contact.address,
                cq.weight,
                cq.color,
                cq.icon
            )");

        $qb = $qb->leftJoin("cq.contact", "contact");
        $qb = $qb->leftJoin("contact.last_status", "last_status");
        $qb = $qb->leftJoin("last_status.group", "last_status_group");

        // По владельцу
        if ($owner_id > 0) {
            $qb = $qb->andWhere("contact.owner = :owner_id")
                ->setParameter("owner_id", $owner_id);
        }

        // По проекту
        if ($project_id > 0) {
            $qb = $qb->andWhere("contact.project = :project_id")
                ->setParameter("project_id", $project_id);
        }

        // Все контакты после visible_after
        $qb = $qb->andWhere("(cq.visible_after <= :visible_after or cq.visible_after is null)")
            ->setParameter("visible_after", new DateTime("now"));

        $qb = $qb->addOrderBy("cq.weight", "DESC"); // Сортирую по весу.
        $qb = $qb->addOrderBy("cq.inner_priority", "DESC"); // Внутренняя сортировка.
        $qb = $qb->addOrderBy("cq.visible_after", "DESC");

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return (new Paginator($qb->getQuery()))
            ->setUseOutputWalkers(false); // Обходчик вывода не требуется.
    }
}
