<?php

namespace App\Entity;

use App\Repository\ContactHistoryRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * @ORM\Entity(repositoryClass=ContactHistoryRepository::class)
 * @ORM\Table(name="contacts_history")
 */
class ContactHistory
{
    /**
     * @ORM\Id
     * @ORM\Column(type="uuid")
     */
    private $id;

    /**
     * @var Contact|null
     * @ORM\Id
     * @ORM\ManyToOne(targetEntity="Contact", inversedBy="history", cascade={"persist"})
     */
    private ?Contact $contact;

    /**
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $call_time;

    /**
     * @var int
     * @ORM\Column(type="bigint")
     */
    private int $call_duration;

    /**
     * 0. Пропущенный
     * 1. Входящий
     * 2. Входящий Отменён
     * 3. Исходящий
     * 4. Исходящий Отменён
     * -----------------
     * @var int
     * @ORM\Column(type="smallint")
     */
    private int $call_direction;

    /**
     * ContactHistory constructor.
     */
    public function __construct()
    {
        $this->call_time = new DateTime();
        $this->id = Uuid::uuid4();
    }

    /**
     * @return mixed
     */
    public function getId()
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
    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    /**
     * @param Contact|null $contact
     */
    public function setContact(?Contact $contact): void
    {
        $this->contact = $contact;
    }

    /**
     * @return DateTime|null
     */
    public function getCallTime(): ?DateTime
    {
        return $this->call_time;
    }

    /**
     * @param DateTime|null $call_time
     */
    public function setCallTime(?DateTime $call_time): void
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
