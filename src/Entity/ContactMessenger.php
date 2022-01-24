<?php

namespace App\Entity;

use App\Repository\ContactMessengerRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Мессенджеры контакта
 *
 * @ORM\Entity(repositoryClass=ContactMessengerRepository::class)
 * @ORM\Table(name="contacts_messengers")
 */
class ContactMessenger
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
     * @ORM\ManyToOne(targetEntity=Contact::class, inversedBy="contactMessengers")
     */
    private ?Contact $contact;

    /**
     * Типы мессенджеров
     *
     * @ORM\ManyToOne(targetEntity=Messenger::class)
     */
    private ?Messenger $messenger;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $label;

    /**
     * Номер телефона привязанный к мессенджерам или никнейм
     *
     * @ORM\Column(type="string", length=20, nullable=true)
     */
    private ?string $raw;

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
     * @return string|null
     */
    public function getLabel(): ?string
    {
        return $this->label;
    }

    /**
     * @param string|null $label
     */
    public function setLabel(?string $label): void
    {
        $this->label = $label;
    }

    /**
     * @return string|null
     */
    public function getRaw(): ?string
    {
        return $this->raw;
    }

    /**
     * @param string|null $raw
     */
    public function setRaw(?string $raw): void
    {
        $this->raw = $raw;
    }
}
