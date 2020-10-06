<?php

namespace App\Entity;

use App\Repository\ContactHistoryRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=ContactHistoryRepository::class)
 * @ORM\Table(name="contacts_history")
 */
class ContactHistory
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private int $id;

    /**
     * @var Contact|null
     * @ORM\ManyToOne(targetEntity="Contact", inversedBy="history", cascade={"persist"})
     */
    private $owner;

    /**
     * @var int
     * @ORM\Column(type="bigint")
     */
    private int $call_time;

    /**
     * @var int
     * @ORM\Column(type="bigint")
     */
    private int $call_duration;

    /**
     * 0. Пропущенный
     * 1. Входящий
     * 2. Исходящий
     * -----------------
     * @var int
     * @ORM\Column(type="smallint")
     */
    private int $call_direction;

    /**
     * @return int
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * @param int $id
     */
    public function setId(int $id): void
    {
        $this->id = $id;
    }

    /**
     * @return Contact|null
     */
    public function getOwner(): ?Contact
    {
        return $this->owner;
    }

    /**
     * @param Contact|null $owner
     */
    public function setOwner(?Contact $owner): void
    {
        $this->owner = $owner;
    }

    /**
     * @return int
     */
    public function getCallTime(): int
    {
        return $this->call_time;
    }

    /**
     * @param int $call_time
     */
    public function setCallTime(int $call_time): void
    {
        $this->call_time = $call_time;
    }

    /**
     * @return int
     */
    public function getCallDuration(): int
    {
        return $this->call_duration;
    }

    /**
     * @param int $call_duration
     */
    public function setCallDuration(int $call_duration): void
    {
        $this->call_duration = $call_duration;
    }

    /**
     * @return int
     */
    public function getCallDirection(): int
    {
        return $this->call_direction;
    }

    /**
     * @param int $call_direction
     */
    public function setCallDirection(int $call_direction): void
    {
        $this->call_direction = $call_direction;
    }
}
