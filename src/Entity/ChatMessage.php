<?php

namespace App\Entity;

use App\Repository\ChatMessageRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * @author Ruslan Saipov <saipov.r@robotkarl.com>
 */
#[ORM\Table(name: 'chat_messages')]
#[ORM\Index(columns: ['organization_id', 'owner_id', 'contact_id'])]
#[ORM\Index(columns: ['text'], flags: ['fulltext'])]
#[ORM\UniqueConstraint(columns: ['messenger_id', 'external_id'])]
#[ORM\Entity(repositoryClass: ChatMessageRepository::class)]
class ChatMessage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    /**
     * Внешний ID сообщения
     * external_id = md5(12345)
     * external_id = md5(DF01_external_id).
     */
    #[ORM\Column(type: 'string', nullable: true, length: 32)]
    private ?string $external_id = null;

    #[ORM\ManyToOne(targetEntity: 'Organization')]
    #[ORM\Cache('READ_ONLY')]
    private ?Organization $organization;

    /**
     * Мессенджер
     */
    #[ORM\ManyToOne(targetEntity: 'ChatMessenger')]
    private ?ChatMessenger $messenger;

    /**
     * Владелец сообщения.
     */
    #[ORM\ManyToOne(targetEntity: 'User')]
    private ?User $owner;

    /**
     * Контакт
     */
    #[ORM\ManyToOne(targetEntity: 'Contact')]
    private ?Contact $contact;

    /**
     * Контент
     */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $text = null;

    /**
     * true  = исходящее
     * false = входящее.
     */
    #[ORM\Column(name: '`out`', type: 'boolean', nullable: true)]
    private ?bool $out = false;

    /**
     * Статус сообщения.
     * Возможные варианты:
     *  "sent" - отправлено
     *  "delivered" - доставлено
     *  "read" - прочитано.
     */
    #[ORM\Column(type: 'message_status_type', nullable: true)]
    private ?string $status = null;

    /**
     * Состояние просмотра.
     */
    #[ORM\Column(type: 'boolean', options: ['default' => 1])]
    private ?bool $viewed = true;

    /**
     * Дата и время создания записи.
     */
    #[ORM\Column(type: 'datetime')]
    private ?DateTime $created_at;

    /**
     * Дата и время обновления.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $updated_at = null;

    public function __construct(
        ChatMessenger $messenger,
        Contact $contact,
        User $owner,
        bool $out
    ) {
        $this->messenger = $messenger;
        $this->contact = $contact;
        $this->owner = $owner;
        $this->organization = $contact->getOrganization();
        $this->out = $out;

        $this->created_at = new DateTime();
    }

    /**
     * @return Uuid|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    public function getMessenger(): ?ChatMessenger
    {
        return $this->messenger;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    public function setText(?string $text): void
    {
        $this->text = $text;
    }

    public function getOut(): ?bool
    {
        return $this->out;
    }

    public function getViewed(): ?string
    {
        return $this->viewed;
    }

    public function setViewed(?string $viewed): void
    {
        $this->viewed = $viewed;
    }

    public function getUpdatedAt(): ?DateTime
    {
        return $this->updated_at;
    }

    public function setUpdatedAt(?DateTime $updated_at): void
    {
        $this->updated_at = $updated_at;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): void
    {
        $this->status = $status;
    }

    public function getCreatedAt(): ?DateTime
    {
        return $this->created_at;
    }

    public function getExternalId(): ?string
    {
        return $this->external_id;
    }

    public function setExternalId(?string $external_id): void
    {
        $this->external_id = $external_id;
    }
}
