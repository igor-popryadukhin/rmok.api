<?php

namespace App\Entity;

use App\Repository\TimeZoneRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Справочная таблица временных зон.
 *
 * @ORM\Entity(repositoryClass=TimeZoneRepository::class)
 * @ORM\Table(name="time_zones", indexes={@ORM\Index(columns={"name"})})
 */
class TimeZone
{
    /**
     * @var int|null
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="smallint")
     */
    private ?int $id;

    /**
     * @var string|null
     * @ORM\Column(type="string", length=50)
     */
    private ?string $name;

    /**
     * @var string|null
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $name_local;

    /**
     * @var int|null
     * @ORM\Column(type="integer", nullable=true)
     */
    private ?int $offset_winter = 0;

    /**
     * @var int|null
     * @ORM\Column(type="integer", nullable=true)
     */
    private ?int $offset_summer= 0;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $offset_string = null;

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    /**
     * @return int|null
     */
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
     * @param string|null $name
     */
    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    /**
     * @return string|null
     */
    public function getNameLocal(): ?string
    {
        return $this->name_local;
    }

    /**
     * @param string|null $name_local
     */
    public function setNameLocal(?string $name_local): void
    {
        $this->name_local = $name_local;
    }

    /**
     * @return int|null
     */
    public function getOffsetWinter(): ?int
    {
        return $this->offset_winter;
    }

    /**
     * @param int $offset_winter
     */
    public function setOffsetWinter(int $offset_winter): void
    {
        $this->offset_winter = $offset_winter;
    }

    /**
     * @return int|null
     */
    public function getOffsetSummer(): ?int
    {
        return $this->offset_summer;
    }

    /**
     * @param int|null $offset_summer
     */
    public function setOffsetSummer(?int $offset_summer): void
    {
        $this->offset_summer = $offset_summer;
    }

    /**
     * @return string|null
     */
    public function getOffsetString(): ?string
    {
        return $this->offset_string;
    }

    /**
     * @param string|null $offset_string
     */
    public function setOffsetString(?string $offset_string): void
    {
        $this->offset_string = $offset_string;
    }

}
