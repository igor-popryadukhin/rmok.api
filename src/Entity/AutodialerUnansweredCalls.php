<?php

namespace Src\Entity;

use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Src\Repository\AutodialerUnansweredCallsRepository;

/**
 * Сброшенные вызовы
 *
 * @ORM\Entity(repositoryClass=AutodialerUnansweredCallsRepository::class)
 * @ORM\Table(name="autodialer_unanswered_calls")
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerUnansweredCalls
{
    /**
     *
     * @var int|null
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * Организация
     *
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization")
     */
    private ?Organization $organization;

    /**
     * Проект
     *
     * @var Project|null
     * @ORM\ManyToOne(targetEntity="Project")
     */
    private ?Project $project;

    /**
     * Владелец (пользователь системы)
     *
     * @var User|null
     * @ORM\ManyToOne(targetEntity="User", inversedBy="contacts")
     */
    private ?User $owner;

    /**
     * Контакт, которому принадлежит запись.
     *
     * @var Contact|null
     * @ORM\ManyToOne(targetEntity="Contact", inversedBy="history", cascade={"persist"}, fetch="EAGER")
     * @ORM\Cache("NONSTRICT_READ_WRITE")
     */
    private ?Contact $contact;

    /**
     * Дата и время создания записи
     * 
     * @var \DateTime
     * @ORM\Column(type="datetime")
     */
    private DateTime $created_at;

    /**
     * @param \Src\Entity\Contact $contact
     */
    public function __construct(Contact $contact)
    {
        $this->organization = $contact->getOrganization();
        $this->project = $contact->getProject();
        $this->owner = $contact->getOwner();
        $this->contact = $contact;

        $this->created_at = new DateTime();
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return \Src\Entity\Organization|null
     */
    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    /**
     * @return \Src\Entity\Project|null
     */
    public function getProject(): ?Project
    {
        return $this->project;
    }

    /**
     * @return \Src\Entity\User|null
     */
    public function getOwner(): ?User
    {
        return $this->owner;
    }

    /**
     * @return \DateTime
     */
    public function getCreatedAt(): DateTime
    {
        return $this->created_at;
    }

    /**
     * @return \Src\Entity\Contact|null
     */
    public function getContact(): ?Contact
    {
        return $this->contact;
    }
}