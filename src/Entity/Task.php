<?php

namespace App\Entity;

use DateTime;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\TaskRepository;

/**
 * @ORM\Entity(repositoryClass=TaskRepository::class)
 * @ORM\Table(name="tasks", indexes={
 *     @ORM\Index(columns={"owner_id", "project_id", "planned_for", "state", "organization_id"}),
 *     @ORM\Index(columns={"organization_id", "state", "planned_for", "created_at"}),
 *     @ORM\Index(columns={"organization_id", "planned_for", "created_at"})
 *    }))
 */
class Task implements OrganizationFilterableInterface, OwnerInterface
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id;

    /**
     * @var string|null
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $description;

    /**
     * @var string|null
     * @ORM\Column(name="`type`", type="task_type")
     */
    private ?string $type = 'task';

    /**
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $planned_for;

    /**
     * @var TimeZone|null
     * @ORM\ManyToOne (targetEntity="TimeZone")
     */
    private ?TimeZone $timezone;

    /**
     * @var string|null
     * @ORM\Column(type="task_state_type", options={"default": "0"})
     */
    private ?string $state = 'pending';

    /**
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $created_at;

    /**
     * @var DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $updated_at = null;

    /**
     * Владелец задачи, он же исполнитель.
     *
     * @var User|null
     * @ORM\ManyToOne(targetEntity="User", inversedBy="tasks", fetch="LAZY")
     */
    private ?User $owner;

    /**
     * Автор задачи.
     *
     * @var User|null
     * @ORM\ManyToOne(targetEntity="User", fetch="EXTRA_LAZY")
     */
    private ?User $author;

    /**
     * Организация.
     *
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization")
     */
    private ?Organization $organization;

    /**
     * Контакт.
     *
     * @var Contact|null
     * @ORM\ManyToOne(targetEntity="Contact", inversedBy="tasks")
     */
    private ?Contact $contact = null;

    /**
     * Проект.
     *
     * @var Project|null
     * @ORM\ManyToOne(targetEntity="Project")
     */
    private ?Project $project = null;

    /**
     * @param \App\Entity\User $owner
     * @param \App\Entity\User $author
     */
    public function __construct(
        User $owner,
        User $author
    )
    {
        $this->owner = $owner;
        $this->author = $author;
        $this->created_at = new DateTime();
        $this->organization = $owner->getOrganization();
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return User|null
     */
    public function getOwner(): ?User
    {
        return $this->owner;
    }

    /**
     * @param User|null $owner
     */
    public function setOwner(?User $owner): void
    {
        $this->owner = $owner;
    }

    /**
     * @return Organization|null
     */
    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    /**
     * @param Organization|null $organization
     */
    public function setOrganization(?Organization $organization): void
    {
        $this->organization = $organization;
    }

    /**
     * @return string|null
     */
    public function getType(): ?string
    {
        return $this->type;
    }

    /**
     * @param string|null $type
     */
    public function setType(?string $type): void
    {
        $this->type = $type;
    }

    /**
     * @return string|null
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }

    /**
     * @param string|null $description
     */
    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    /**
     * @return DateTime|null
     */
    public function getPlannedFor(): ?DateTime
    {
        return $this->planned_for;
    }

    /**
     * @param DateTime|null $planned_for
     */
    public function setPlannedFor(?DateTime $planned_for): void
    {
        $this->planned_for = $planned_for;
    }

    /**
     * @return string|null
     */
    public function getState(): ?string
    {
        return $this->state;
    }

    /**
     * @param string $state
     */
    public function setState(string $state): void
    {
        $this->state = $state;
    }

    /**
     * @return User|null
     */
    public function getAuthor(): ?User
    {
        return $this->author;
    }

    /**
     * @param User|null $author
     */
    public function setAuthor(?User $author): void
    {
        $this->author = $author;
    }

    /**
     * @return DateTime|integer
     */
    public function getCreatedAt($timestamp = false)
    {
        if ($timestamp and $this->created_at instanceof DateTime) {
            return $this->created_at->getTimestamp();
        }
        return $this->created_at;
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
    public function getUpdatedAt(): ?DateTime
    {
        return $this->updated_at;
    }

    /**
     * @param DateTime|null $updated_at
     */
    public function setUpdatedAt(?DateTime $updated_at): void
    {
        $this->updated_at = $updated_at;
    }

    /**
     * @return Project|null
     */
    public function getProject(): ?Project
    {
        return $this->project;
    }

    /**
     * @param Project|null $project
     */
    public function setProject(?Project $project): void
    {
        $this->project = $project;
    }

    /**
     * @return \App\Entity\TimeZone|null
     */
    public function getTimezone(): ?TimeZone
    {
        return $this->timezone;
    }

    /**
     * @param \App\Entity\TimeZone|null $timezone
     */
    public function setTimezone(?TimeZone $timezone): void
    {
        $this->timezone = $timezone;
    }
}
