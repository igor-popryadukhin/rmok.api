<?php

namespace App\Message;

/**
 * Вычисляет параметры очереди.
 */
final class ContactComputeQueue
{
    private int $user_id;
    private array $contact_ids = [];


    /**
     * @param int $user_id
     */
    public function __construct(int $user_id)
    {
        $this->user_id = $user_id;
    }

    /**
     * @return int
     */
    public function getUserId(): int
    {
        return $this->user_id;
    }

    /**
     * @return array
     */
    public function getContactIds(): array
    {
        return $this->contact_ids;
    }

    /**
     * @param array $contact_ids
     */
    public function setContactIds(array $contact_ids): void
    {
        $this->contact_ids = $contact_ids;
    }

}
