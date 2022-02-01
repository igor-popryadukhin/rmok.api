<?php

namespace App\Entity;

use App\Repository\ChatMessageRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=ChatMessageRepository::class)
 * @ORM\Table(name="chat_messages", indexes={
 *     @ORM\Index(columns={"organization_id", "owner_id", "contact_id"}),
 *     @ORM\Index(columns={"text"} , flags={"fulltext"})
 *    })
 *
 * @author Ruslan Saipov <saipov.r@robotkarl.com>
 */
class ChatMessage
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id;

    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization")
     * @ORM\Cache("READ_ONLY")
     */
    private ?Organization $organization;

    /**
     * Мессенджер
     *
     * @ORM\ManyToOne(targetEntity="ChatMessenger")
     */
    private ?ChatMessenger $messenger;

    /**
     * Владелец сообщения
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
     * Контент
     *
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $text = null;

    /**
     * Направление сообщения.
     * Возможные варианты outgoing или incoming
     *
     * @var string|null
     * @ORM\Column(type="message_direction_type", nullable=true)
     */
    private ?string $direction = null;

    /**
     * Статус сообщения.
     * Возможные варианты:
     *  "sent" - отправлено
     *  "delivered" - доставлено
     *  "read" - прочитано
     *
     * @var string|null
     * @ORM\Column(type="message_status_type", nullable=true)
     */
    private ?string $status = null;

    /**
     * Состояние просмотра
     *
     * @var string|null
     * @ORM\Column(type="boolean", options={"viewed": 1})
     */
    private ?bool $viewed = true;

    /**
     * Дата и время создания записи.
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $created_at;

    /**
     * Дата и время обновления
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $updated_at = null;

    /**
     * @param \App\Entity\ChatMessenger $messenger
     * @param \App\Entity\Contact       $contact
     * @param \App\Entity\User          $owner
     * @param string                    $direction
     */
    public function __construct(
        ChatMessenger $messenger,
        Contact       $contact,
        User          $owner,
        string        $direction
    )
    {
        $this->messenger = $messenger;
        $this->contact = $contact;
        $this->owner = $owner;
        $this->organization = $contact->getOrganization();
        $this->direction = $direction;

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
     * @return \App\Entity\ChatMessenger|null
     */
    public function getMessenger(): ?ChatMessenger
    {
        return $this->messenger;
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
     * @return string|null
     */
    public function getText(): ?string
    {
        return $this->text;
    }

    /**
     * @param string|null $text
     */
    public function setText(?string $text): void
    {
        $this->text = $text;
    }

    /**
     * @return string|null
     */
    public function getDirection(): ?string
    {
        return $this->direction;
    }

    /**
     * @return string|null
     */
    public function getViewed(): ?string
    {
        return $this->viewed;
    }

    /**
     * @param string|null $viewed
     */
    public function setViewed(?string $viewed): void
    {
        $this->viewed = $viewed;
    }

    /**
     * @return \DateTime|null
     */
    public function getUpdatedAt(): ?DateTime
    {
        return $this->updated_at;
    }

    /**
     * @param \DateTime|null $updated_at
     */
    public function setUpdatedAt(?DateTime $updated_at): void
    {
        $this->updated_at = $updated_at;
    }

    /**
     * @return string|null
     */
    public function getStatus(): ?string
    {
        return $this->status;
    }

    /**
     * @param string|null $status
     */
    public function setStatus(?string $status): void
    {
        $this->status = $status;
    }

    /**
     * @return \DateTime|null
     */
    public function getCreatedAt(): ?DateTime
    {
        return $this->created_at;
    }


}
