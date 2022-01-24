<?php

namespace App\Entity;

use App\Repository\ConversationRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Диалоги (Чаты)
 *
 * @ORM\Entity(repositoryClass=ConversationRepository::class)
 * @ORM\Table(name="conversations", indexes={
 *     @ORM\Index(columns={"created_at", "contact_id", "messenger_id"})
 *    })
 */
class Conversation
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id;

    /**
     * Контакт
     *
     * @ORM\ManyToOne(targetEntity=Contact::class, inversedBy="conversations")
     */
    private ?Contact $contact;

    /**
     * Тип мессенджера
     *
     * @ORM\ManyToOne(targetEntity=Messenger::class)
     */
    private ?Messenger $messenger;

    /**
     * Множества сообщений диалога (чата)
     *
     * @ORM\OneToMany(targetEntity=Message::class, mappedBy="conversation")
     */
    private ArrayCollection $messages;

    /**
     * Дата и время создания записи.
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $created_at;

    public function __construct()
    {
        $this->messages = new ArrayCollection();
        $this->created_at = new DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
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
     * @return Messenger|null
     */
    public function getMessenger(): ?Messenger
    {
        return $this->messenger;
    }

    /**
     * @param Messenger|null $messenger
     */
    public function setMessenger(?Messenger $messenger): void
    {
        $this->messenger = $messenger;
    }

    /**
     * @return Collection|Message[]
     */
    public function getMessages(): Collection
    {
        return $this->messages;
    }

    /**
     * @param Message $message
     *
     * @return $this
     */
    public function addMessage(Message $message): self
    {
        if (!$this->messages->contains($message)) {
            $this->messages[] = $message;
            $message->setConversation($this);
        }

        return $this;
    }

    /**
     * @param Message $message
     *
     * @return $this
     */
    public function removeMessage(Message $message): self
    {
        if ($this->messages->removeElement($message)) {
            // set the owning side to null (unless already changed)
            if ($message->getConversation() === $this) {
                $message->setConversation(null);
            }
        }

        return $this;
    }

    /**
     * @return DateTime|null
     */
    public function getCreatedAt(): ?DateTime
    {
        return $this->created_at;
    }
}
