<?php

namespace App\Message;

class CreateNewTaskMessage
{
    private array $data;
    private int $contact_id;
    private int $originator;

    public function __construct(int $contact_id, array $data, int $originator)
    {
        $this->contact_id = $contact_id;
        $this->data = $data;
        $this->originator = $originator;
    }

    public function getData(): array
    {
        return $this->data;
    }

    public function getContactId(): int
    {
        return $this->contact_id;
    }

    public function getOriginator(): int
    {
        return $this->originator;
    }
}
