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
    private ?DateTime $start_time;

    /**
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $end_time;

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
        $this->start_time = new DateTime();
        $this->end_time = new DateTime();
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
    public function getStartTime(): ?DateTime
    {
        return $this->start_time;
    }

    /**
     * @param DateTime|null $start_time
     */
    public function setStartTime(?DateTime $start_time): void
    {
        $this->start_time = $start_time;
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

    /**
     * @return DateTime|null
     */
    public function getEndTime(): ?DateTime
    {
        return $this->end_time;
    }

    /**
     * @param DateTime|null $end_time
     */
    public function setEndTime(?DateTime $end_time): void
    {
        $this->end_time = $end_time;
    }
}
