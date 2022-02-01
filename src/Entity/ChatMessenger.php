<?php

namespace App\Entity;

use App\Repository\ChatMessengerRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Справочник мессенджеров (Telegram, WhatsApp etc)
 *
 * @ORM\Entity(repositoryClass=ChatMessengerRepository::class)
 * @ORM\Table(name="chat_messengers")
 *
 * @author Ruslan Saipov <saipov.r@robotkarl.com>
 */
class ChatMessenger
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id;

    /**
     * Название мессенджера
     *
     * @ORM\Column(type="string", length=120)
     */
    private ?string $name;

    /**
     * Название мессенджера
     *
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $icon;

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return string|null
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * @param string $name
     */
    public function setName(string $name): void
    {
        $this->name = $name;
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
     */
    public function setIcon(?string $icon): void
    {
        $this->icon = $icon;
    }
}
