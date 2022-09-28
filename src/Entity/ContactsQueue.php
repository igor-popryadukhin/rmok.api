<?php

namespace App\Entity;

use App\Repository\ContactsQueueRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'contacts_queue')]
#[ORM\Entity(repositoryClass: ContactsQueueRepository::class)]
class ContactsQueue
{
    #[ORM\Id]
    #[ORM\OneToOne(targetEntity: Contact::class, inversedBy: 'queue')]
    private ?Contact $contact;

    /**
     * Вес/приоритет
     */
    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $weight = null;

    #[ORM\Column(type: 'string', length: 9, nullable: true)]
    private ?string $color = null;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $icon = null;

    /**
     * Виден после.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $visible_after = null;

    /**
     * Внутренний порядок.
     */
    #[ORM\Column(type: 'integer', nullable: true)]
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

    public function getWeight(): ?float
    {
        return $this->weight;
    }

    /**
     * @return \App\Entity\ContactsQueue
     */
    public function setWeight(?float $weight): self
    {
        $this->weight = $weight;

        return $this;
    }

    public function getColor(): ?string
    {
        return $this->color;
    }

    /**
     * @return \App\Entity\ContactsQueue
     */
    public function setColor(?string $color): self
    {
        $this->color = $color;

        return $this;
    }

    public function getVisibleAfter(): ?DateTime
    {
        return $this->visible_after;
    }

    public function setVisibleAfter(?DateTime $visible_after): void
    {
        $this->visible_after = $visible_after;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    /**
     * @return \App\Entity\ContactsQueue
     */
    public function setIcon(?string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    public function getInnerPriority(): ?int
    {
        return $this->inner_priority;
    }

    public function setInnerPriority(?int $inner_priority): void
    {
        $this->inner_priority = $inner_priority;
    }
}
