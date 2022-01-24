<?php

namespace App\Entity;

use App\Repository\MessageRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

/**
 * Сообщения диалога
 *
 * @ORM\Entity(repositoryClass=MessageRepository::class)
 * @ORM\Table(name="messages", indexes={
 *     @ORM\Index(columns={"created_at", "user_id", "conversation_id"}),
 *     @ORM\Index(columns={"text"} , flags={"fulltext"})
 *    })
 */
class Message
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id;

    /**
     * Диалог
     *
     * @ORM\ManyToOne(targetEntity=Conversation::class)
     */
    private ?Conversation $conversation;

    /**
     * Пользователь диалога
     *
     * @ORM\ManyToOne(targetEntity="User")
     */
    private ?User $user;

    /**
     * Сообщение
     *
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $text = null;

    /**
     * Дата и время создания записи.
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $created_at;

    /**
     * Направление сообщения.
     * Возможные варианты outgoing или incoming
     *
     * @var string|null
     * @ORM\Column(type="message_direction_type")
     */
    private ?string $direction = "outgoing";

    /**
     * Статус сообщения.
     * Возможные варианты:
     *  "sent" - отправлено
     *  "delivered" - доставлено
     *  "read" - прочитано
     *
     * @var string|null
     * @ORM\Column(type="message_status_type")
     */
    private ?string $status = "sent";

    public function __construct()
    {
         $this->created_at = new DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return Conversation|null
     */
    public function getConversation(): ?Conversation
    {
        return $this->conversation;
    }

    /**
     * @param Conversation|null $conversation
     */
    public function setConversation(?Conversation $conversation): void
    {
        $this->conversation = $conversation;
    }

    /**
     * @return User|null
     */
    public function getUser(): ?User
    {
        return $this->user;
    }

    /**
     * @param User|null $user
     */
    public function setUser(?User $user): void
    {
        $this->user = $user;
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
     * @return DateTime|null
     */
    public function getCreatedAt(): ?DateTime
    {
        return $this->created_at;
    }

    /**
     * @return string|null
     */
    public function getDirection(): ?string
    {
        return $this->direction;
    }

    /**
     * @param string|null $direction
     */
    public function setDirection(?string $direction): void
    {
        $this->direction = $direction;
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
}
