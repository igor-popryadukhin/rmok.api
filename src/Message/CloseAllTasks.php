<?php

namespace App\Message;

/**
 * Закрыть все задачи контакта.
 */
final class CloseAllTasks
{
    private int $contact_id;

    /**
     * @param int $contact_id Идентификатор контакта.
     */
    public function __construct(int $contact_id)
    {
        $this->contact_id = $contact_id;
    }

    /**
     * @return int
     */
    public function getContactId(): int
    {
        return $this->contact_id;
    }
}
