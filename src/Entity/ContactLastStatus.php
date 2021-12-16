<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\ContactLastStatusRepository;

/**
 * @ORM\Entity(repositoryClass=ContactLastStatusRepository::class)
 * @ORM\Table(name="contacts_last_statuses",
 *      uniqueConstraints={@ORM\UniqueConstraint(columns={"contact_id", "owner_id", "project_id"})}
 * )
 */
class ContactLastStatus
{
    /**
     * @var Contact|null
     * @ORM\Id
     * @ORM\ManyToOne(targetEntity="Contact", inversedBy="last_statuses")
     */
    private ?Contact $contact;

    /**
     * @var User|null
     * @ORM\Id
     * @ORM\ManyToOne(targetEntity="User")
     */
    private ?User $owner;

    /**
     * @var Project|null
     * @ORM\Id
     * @ORM\ManyToOne(targetEntity="Project")
     */
    private ?Project $project;

    /**
     * @var Status|null
     * @ORM\ManyToOne(targetEntity="Status")
     */
    private ?Status $status;

    /**
     * @param Contact $contact
     * @param User    $owner
     * @param Project $project
     * @param Status  $status
     */
    public function __construct(Contact $contact, User $owner, Project $project, Status $status)
    {
        $this->contact = $contact;
        $this->owner = $owner;
        $this->project = $project;
        $this->status = $status;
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
     * @return Status|null
     */
    public function getStatus(): ?Status
    {
        return $this->status;
    }

    /**
     * @param Status|null $status
     */
    public function setStatus(?Status $status): void
    {
        $this->status = $status;
    }
}
