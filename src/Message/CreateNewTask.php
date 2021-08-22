<?php

namespace Src\Message;

/**
 *
 */
class CreateNewTask
{
    private array $data;
    private int $contact_id;
    private int $originator;

    /**
     * @param int   $contact_id
     * @param array $data
     * @param int   $originator
     */
    public function __construct(int $contact_id, array $data, int $originator)
    {
        $this->contact_id = $contact_id;
        $this->data = $data;
        $this->originator = $originator;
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

    /**
     * @return int
     */
    public function getOriginator(): int
    {
        return $this->originator;
    }
}