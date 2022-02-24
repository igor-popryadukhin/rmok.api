<?php

namespace App\Entity;

use App\Repository\ContactLastActionRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=ContactLastActionRepository::class)
 * @ORM\Table(name="contacts_last_actions")
 */
class ContactLastAction
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization")
     * @ORM\Cache("READ_ONLY")
     */
    private ?Organization $organization;

    /**
     * Владелец последнего действия
     *
     * @ORM\ManyToOne(targetEntity="User")
     */
    private ?User $owner;

    /**
     * Контакт
     *
     * @ORM\ManyToOne(targetEntity="Contact")
     */
    private ?Contact $contact;

    /**
     * Тип действия.
     *
     * @var string|null
     * @ORM\Column(type="contact_last_action_type", options={"default": 0})
     */
    private ?string $action;

    /**
     * Возможные значения последнего действия
     *
     * @var string|null
     * @ORM\Column(type="text", nullable=true, options={"default": null})
     */
    private ?string $value = null;

    /**
     * Дата и время создания записи.
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $created_at;

    /**
     * @param Contact $contact
     * @param User    $owner
     */
    public function __construct(
        Contact       $contact,
        User          $owner,
    )
    {
        $this->contact = $contact;
        $this->owner = $owner;
        $this->organization = $contact->getOrganization();

        $this->created_at = new DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return \App\Entity\Organization|null
     */
    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    /**
     * @return \App\Entity\User|null
     */
    public function getOwner(): ?User
    {
        return $this->owner;
    }

    /**
     * @return \App\Entity\Contact|null
     */
    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    /**
     * @return \DateTime|null
     */
    public function getCreatedAt(): ?DateTime
    {
        return $this->created_at;
    }

    /**
     * @return string|null
     */
    public function getValue(): ?string
    {
        return $this->value;
    }

    /**
     * @param string|null $value
     */
    public function setValue(?string $value): void
    {
        $this->value = $value;
    }

    /**
     * @return string|null
     */
    public function getAction(): ?string
    {
        return $this->action;
    }

    /**
     * @param string|null $action
     */
    public function setAction(?string $action): void
    {
        $this->action = $action;
    }
}
