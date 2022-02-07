<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\ContactLastStatusRepository;

/**
 * Последний статус контакта.
 *
 * @ORM\Entity(repositoryClass=ContactLastStatusRepository::class)
 * @ORM\Table(name="contacts_last_statuses",
 *      uniqueConstraints={@ORM\UniqueConstraint(columns={"contact_id", "project_id"})}
 * )
 */
class ContactLastStatus
{
    /**
     * Контакт.
     *
     * @var Contact
     * @ORM\Id
     * @ORM\ManyToOne(targetEntity="Contact", inversedBy="last_statuses")
     */
    private Contact $contact;

    /**
     * Проект.
     *
     * @var Project
     * @ORM\Id
     * @ORM\ManyToOne(targetEntity="Project")
     */
    private Project $project;

    /**
     * Статус.
     *
     * @var Status
     * @ORM\ManyToOne(targetEntity="Status")
     */
    private Status $status;

    /**
     * @param Contact $contact
     * @param User    $owner
     * @param Project $project
     * @param Status  $status
     */
    public function __construct(Contact $contact, Project $project, Status $status)
    {
        $this->contact = $contact;
        $this->project = $project;
        $this->status = $status;
    }

    /**
     * @return \App\Entity\Contact
     */
    public function getContact(): Contact
    {
        return $this->contact;
    }

    /**
     * @return \App\Entity\Project
     */
    public function getProject(): Project
    {
        return $this->project;
    }

    /**
     * @return \App\Entity\Status
     */
    public function getStatus(): Status
    {
        return $this->status;
    }

    /**
     * @param \App\Entity\Status $status
     */
    public function setStatus(Status $status): void
    {
        $this->status = $status;
    }
}
