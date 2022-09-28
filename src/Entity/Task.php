<?php

namespace App\Entity;

use App\Repository\TaskRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'tasks')]
#[ORM\Index(columns: ['owner_id', 'project_id', 'planned_for', 'state', 'organization_id'])]
#[ORM\Index(columns: ['organization_id', 'state', 'planned_for', 'created_at'])]
#[ORM\Index(columns: ['organization_id', 'planned_for', 'created_at'])]
#[ORM\Entity(repositoryClass: TaskRepository::class)]
class Task implements OrganizationFilterableInterface, OwnerInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description;

    #[ORM\Column(name: '`type`', type: 'task_type')]
    private ?string $type = 'task';

    #[ORM\Column(type: 'datetime')]
    private ?DateTime $planned_for;

    #[ORM\ManyToOne(targetEntity: 'TimeZone')]
    private ?TimeZone $timezone;

    #[ORM\Column(type: 'task_state_type', options: ['default' => 0])]
    private ?string $state = 'pending';

    #[ORM\Column(type: 'datetime')]
    private ?DateTime $created_at;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $updated_at = null;

    /**
     * Владелец задачи, он же исполнитель.
     */
    #[ORM\ManyToOne(targetEntity: 'User', inversedBy: 'tasks', fetch: 'LAZY')]
    private ?User $owner;

    /**
     * Автор задачи.
     */
    #[ORM\ManyToOne(targetEntity: 'User', fetch: 'EXTRA_LAZY')]
    private ?User $author;

    /**
     * Организация.
     */
    #[ORM\ManyToOne(targetEntity: 'Organization')]
    private ?Organization $organization;

    /**
     * Контакт.
     */
    #[ORM\ManyToOne(targetEntity: 'Contact', inversedBy: 'tasks')]
    private ?Contact $contact = null;

    /**
     * Проект.
     */
    #[ORM\ManyToOne(targetEntity: 'Project')]
    private ?Project $project = null;

    public function __construct(
        User $owner,
        User $author
    ) {
        $this->owner = $owner;
        $this->author = $author;
        $this->created_at = new DateTime();
        $this->organization = $owner->getOrganization();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): void
    {
        $this->owner = $owner;
    }

    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): void
    {
        $this->type = $type;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getPlannedFor(): ?DateTime
    {
        return $this->planned_for;
    }

    public function setPlannedFor(?DateTime $planned_for): void
    {
        $this->planned_for = $planned_for;
    }

    public function getState(): ?string
    {
        return $this->state;
    }

    public function setState(string $state): void
    {
        $this->state = $state;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function setAuthor(?User $author): void
    {
        $this->author = $author;
    }

    /**
     * @return DateTime|int
     */
    public function getCreatedAt($timestamp = false)
    {
        if ($timestamp and $this->created_at instanceof DateTime) {
            return $this->created_at->getTimestamp();
        }

        return $this->created_at;
    }

    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    public function setContact(?Contact $contact): void
    {
        $this->contact = $contact;
    }

    public function getUpdatedAt(): ?DateTime
    {
        return $this->updated_at;
    }

    public function setUpdatedAt(?DateTime $updated_at): void
    {
        $this->updated_at = $updated_at;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function setProject(?Project $project): void
    {
        $this->project = $project;
    }

    public function getTimezone(): ?TimeZone
    {
        return $this->timezone;
    }

    public function setTimezone(?TimeZone $timezone): void
    {
        $this->timezone = $timezone;
    }
}
