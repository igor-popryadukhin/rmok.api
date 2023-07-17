<?php

namespace App\Entity;

use App\Repository\ChatMessengerRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Справочник мессенджеров (Telegram, WhatsApp etc).
 *
 * @author Ruslan Saipov <saipov.r@robotkarl.com>
 */
#[ORM\Table(name: 'chat_messengers')]
#[ORM\Entity(repositoryClass: ChatMessengerRepository::class)]
class ChatMessenger
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 32, unique: true)]
    private ?string $string_id;

    /**
     * Название мессенджера.
     */
    #[ORM\Column(type: 'string', length: 120)]
    private ?string $name;

    /**
     * Иконка мессенджера.
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $icon;

    /**
     * Названия роута для перехода.
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $route_to;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function setIcon(?string $icon): void
    {
        $this->icon = $icon;
    }

    public function getRouteTo(): ?string
    {
        return $this->route_to;
    }

    public function setRouteTo(?string $route_to): void
    {
        $this->route_to = $route_to;
    }

    public function getStringID(): ?string
    {
        return $this->string_id;
    }

    public function setStringID(?string $string_id): void
    {
        $this->string_id = $string_id;
    }
}
