<?php

namespace App\Entity;

use DateTime;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\ContactsQueueRepository;

/**
 * @ORM\Entity(repositoryClass=ContactsQueueRepository::class)
 * @ORM\Table(name="contacts_queue")
 */
class ContactsQueue
{

    /**
     *
     * @var Contact|null
     * @ORM\Id
     * @ORM\OneToOne(targetEntity="Contact", inversedBy="queue")
     */
    private ?Contact $contact;

    /**
     * Вес/приоритет
     *
     * @ORM\Column(type="float", nullable=true)
     */
    private ?float $weight = null;

    /**
     *
     * @ORM\Column(type="string", length=9, nullable=true)
     */
    private ?string $color = null;

    /**
     *
     * @ORM\Column(type="string", length=100, nullable=true)
     */
    private ?string $icon = null;

    /**
     * Виден после
     *
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $visible_after = null;

    /**
     * Внутренний порядок
     *
     * @ORM\Column(type="integer", nullable=true)
     */
    private ?int $inner_priority = null;

    /**
     * @param \App\Entity\Contact $contact
     */
    public function __construct(Contact $contact)
    {
        $this->contact = $contact;
    }

    /**
     * @return \App\Entity\Contact|null
     */
    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    /**
     * @param \App\Entity\Contact|null $contact
     *
     * @return \App\Entity\ContactsQueue
     */
    public function setContact(?Contact $contact): self
    {
        $this->contact = $contact;

        return $this;
    }

    /**
     * @return float|null
     */
    public function getWeight(): ?float
    {
        return $this->weight;
    }

    /**
     * @param float|null $weight
     *
     * @return \App\Entity\ContactsQueue
     */
    public function setWeight(?float $weight): self
    {
        $this->weight = $weight;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getColor(): ?string
    {
        return $this->color;
    }

    /**
     * @param string|null $color
     *
     * @return \App\Entity\ContactsQueue
     */
    public function setColor(?string $color): self
    {
        $this->color = $color;

        return $this;
    }

    /**
     * @return \DateTime|null
     */
    public function getVisibleAfter(): ?DateTime
    {
        return $this->visible_after;
    }

    /**
     * @param \DateTime|null $visible_after
     */
    public function setVisibleAfter(?DateTime $visible_after): void
    {
        $this->visible_after = $visible_after;
    }

    /**
     * @return string|null
     */
    public function getIcon(): ?string
    {
        return $this->icon;
    }

    /**
     * @param string|null $icon
     *
     * @return \App\Entity\ContactsQueue
     */
    public function setIcon(?string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    /**
     * @return int|null
     */
    public function getInnerPriority(): ?int
    {
        return $this->inner_priority;
    }

    /**
     * @param int|null $inner_priority
     */
    public function setInnerPriority(?int $inner_priority): void
    {
        $this->inner_priority = $inner_priority;
    }
}
