<?php

namespace Src\Message;

/**
 *
 */
class CreateNewTask
{
    private array $data;
    private int $contact_id;

    /**
     * @param int   $contact_id
     * @param array $data
     */
    public function __construct(int $contact_id, array $data)
    {
        $this->contact_id = $contact_id;
        $this->data = $data;
    }

    /**
     * @return array
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * @return int
     */
    public function getContactId(): int
    {
        return $this->contact_id;
    }
}