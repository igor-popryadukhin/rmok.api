<?php

namespace App\Entity;

use App\Repository\NotificationRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'notifications')]
#[ORM\Entity(repositoryClass: NotificationRepository::class)]
class Notification implements OwnerInterface, NotificationAlreadyInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\Column(type: 'text')]
    private ?string $message = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $icon = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $url = null;

    #[ORM\Column(type: 'notification_priority_type')]
    private ?string $priority = 'normal';

    #[ORM\Column(type: 'boolean')]
    private ?bool $already = false;

    /**
     * Владелец уведомления.
     *
     * @var User|null
     */
    #[ORM\ManyToOne(targetEntity: 'User')]
    private User $owner;

    #[ORM\ManyToOne(targetEntity: 'Organization', fetch: 'LAZY')]
    #[ORM\Cache('NONSTRICT_READ_WRITE')]
    private ?Organization $organization;

    /**
     * Дата и время создания исторической записи.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $created_at;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $link_type = null;

    public function __construct(User $owner, string $message)
    {
        $this->organization = $owner->getOrganization();
        $this->owner = $owner;
        $this->message = $message;
        $this->created_at = new DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    /**
     * @return void
     */
    public function setAlready(?int $already)
    {
        $this->already = $already;
    }

    /**
     * @return DateTime|int|null
     */
    public function getCreatedAt(bool $timestamp = false)
    {
        if ($timestamp and $this->created_at instanceof DateTime) {
            return $this->created_at->getTimestamp();
        }

        return $this->created_at;
    }

    public function getPriority(): ?string
    {
        return $this->priority;
    }

    public function setPriority(?string $priority): void
    {
        $this->priority = $priority;
    }

    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): void
    {
        $this->url = $url;
    }

    public function getAlready(): ?bool
    {
        return $this->already;
    }

    public function getLinkType(): ?string
    {
        return $this->link_type;
    }

    public function setLinkType(?string $link_type): void
    {
        $this->link_type = $link_type;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function setIcon(?string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }
}
