<?php

namespace App\Repository;

use App\Entity\ChatMessage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ChatMessage|null find($id, $lockMode = null, $lockVersion = null)
 * @method ChatMessage|null findOneBy(array $criteria, array $orderBy = null)
 * @method ChatMessage[]    findAll()
 * @method ChatMessage[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ChatMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ChatMessage::class);
    }

    /**
     * @param int $contact_id
     * @param int $offset
     * @param int $count
     *
     * @return array
     */
    public function fetch(
        int $contact_id,
        int $offset = 0,
        int $count = 50
    ): array
    {
        $qb = $this->createQueryBuilder("cm");
        $qb = $qb->select("cm.id as id");
        $qb = $qb->addSelect("cm.text as text");
        $qb = $qb->addSelect("cm.out as out");
        $qb = $qb->addSelect("cm.status as status");
        $qb = $qb->addSelect("TRIM(CONCAT_WS(' ', owner.last_name, owner.first_name, owner.middle_name)) as owner_name");
        $qb = $qb->addSelect("TRIM(CONCAT_WS(' ', contact.last_name, contact.first_name, contact.middle_name)) as contact_name");
        $qb = $qb->addSelect("cm.created_at as created_at");

        $qb = $qb->leftJoin("cm.owner", "owner");
        $qb = $qb->leftJoin("cm.contact", "contact");

        $qb = $qb->andWhere("cm.contact = :contact_id")
            ->setParameter("contact_id", $contact_id);

        $qb = $qb->orderBy("cm.id", "DESC");

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        return $qb->getQuery()->getArrayResult();
    }

}
