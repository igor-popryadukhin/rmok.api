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
     * @param int $organization_id
     * @param int $contact_id
     * @param int $offset
     * @param int $limit
     *
     * @return void
     * @throws \Doctrine\DBAL\Exception
     */
    public function fetch(
        int $organization_id,
        int $contact_id,
        int $offset = 0,
        int $limit = 50
    )
    {
        return $this->getEntityManager()
            ->getConnection()
            ->fetchAllAssociative(<<<SQL
SELECT *
FROM (
         SELECT msg.id                                                         as id,
                msg.text                                                       as text,
                msg.direction                                                  as direction,
                msg.status                                                     as status,
                msg.created_at                                                 as created_at,
                msg.updated_at                                                 as updated_at,
                TRIM(CONCAT_WS(' ', u.last_name, u.first_name, u.middle_name)) as owner_name,
                TRIM(CONCAT_WS(' ', c.last_name, c.first_name, c.middle_name)) as contact_name
         FROM chat_messages msg
                  LEFT JOIN users u ON u.id = msg.owner_id
                  LEFT JOIN contacts c ON c.id = msg.contact_id
         WHERE msg.organization_id = :organization_id
           AND msg.contact_id = :contact_id
         ORDER BY msg.id DESC
         LIMIT $limit OFFSET $offset
     ) t
ORDER BY id ASC
SQL,
                [
                    "organization_id" => $organization_id,
                    "contact_id" => $contact_id
                ]);
    }

}
