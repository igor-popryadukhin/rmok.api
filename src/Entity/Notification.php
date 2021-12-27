<?php

namespace App\Entity;

use App\Repository\NotificationRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=NotificationRepository::class)
 * @ORM\Table(name="notifications")
 */
class Notification implements OwnerInterface, NotificationAlreadyInterface
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * @ORM\Column(type="text")
     */
    private ?string $message = null;

    /**
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $icon = null;

    /**
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $url = null;

    /**
     * @ORM\Column(type="notification_priority_type")
     */
    private ?string $priority = 'normal';

    /**
     * @ORM\Column(type="boolean")
     */
    private ?bool $already = false;

    /**
     * Владелец уведомления
     *
     * @var User|null
     * @ORM\ManyToOne(targetEntity="User")
     */
    private User $owner;

    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization", fetch="LAZY")
     * @ORM\Cache("NONSTRICT_READ_WRITE")
     */
    private ?Organization $organization;

    /**
     * Дата и время создания исторической записи
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $created_at;

    /**
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $link_type = null;

    public function __construct(User $owner, string $message)
    {
        $this->organization = $owner->getOrganization();
        $this->owner = $owner;
        $this->message = $message;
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
     * @return string|null
     */
    public function getMessage(): ?string
    {
        return $this->message;
    }

    /**
     * @return User|null
     */
    public function getOwner(): ?User
    {
        return $this->owner;
    }

    /**
     * @param int|null $already
     *
     * @return void
     */
    public function setAlready(?int $already)
    {
        $this->already = $already;
    }

    /**
     * @param bool $timestamp
     *
     * @return DateTime|int|null
     */
    public function getCreatedAt(bool $timestamp = false)
    {
        if ($timestamp and $this->created_at instanceof DateTime) {
            return $this->created_at->getTimestamp();
        }
        return $this->created_at;
    }

    /**
     * @return string|null
     */
    public function getPriority(): ?string
    {
        return $this->priority;
    }

    /**
     * @param string|null $priority
     */
    public function setPriority(?string $priority): void
    {
        $this->priority = $priority;
    }

    /**
     * @return Organization|null
     */
    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    /**
     * @return string|null
     */
    public function getUrl(): ?string
    {
        return $this->url;
    }

    /**
     * @param string|null $url
     */
    public function setUrl(?string $url): void
    {
        $this->url = $url;
    }

    /**
     * @return bool|null
     */
    public function getAlready(): ?bool
    {
        return $this->already;
    }

    /**
     * @return string|null
     */
    public function getLinkType(): ?string
    {
        return $this->link_type;
    }

    /**
     * @param string|null $link_type
     */
    public function setLinkType(?string $link_type): void
    {
        $this->link_type = $link_type;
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
     * @return \App\Entity\Notification
     */
    public function setIcon(?string $icon): self
    {
        $this->icon = $icon;
        return $this;
    }
}
