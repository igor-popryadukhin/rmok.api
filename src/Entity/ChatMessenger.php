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
     * @ORM\Column(type="string", length=32, unique=true)
     */
    private ?string $string_id;

    /**
     * Название мессенджера
     *
     * @ORM\Column(type="string", length=120)
     */
    private ?string $name;

    /**
     * Иконка мессенджера
     *
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $icon;

    /**
     * Названия роута для перехода
     *
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $route_to;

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

    /**
     * @return string|null
     */
    public function getRouteTo(): ?string
    {
        return $this->route_to;
    }

    /**
     * @param string|null $route_to
     */
    public function setRouteTo(?string $route_to): void
    {
        $this->route_to = $route_to;
    }

    /**
     * @return string|null
     */
    public function getStringID(): ?string
    {
        return $this->string_id;
    }

    /**
     * @param string|null $string_id
     */
    public function setStringID(?string $string_id): void
    {
        $this->string_id = $string_id;
    }
}
