<?php

namespace App\Entity;

use App\Repository\MessengerRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Справочник мессенджеров (Telegram, WhatsApp etc)
 *
 * @ORM\Entity(repositoryClass=MessengerRepository::class)
 * @ORM\Table(name="chat_messengers")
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
}
