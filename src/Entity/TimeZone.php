<?php

namespace App\Entity;

use App\Repository\TimeZoneRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Справочная таблица временных зон.
 */
#[ORM\Table(name: 'time_zones')]
#[ORM\Index(columns: ['name'])]
#[ORM\Entity(repositoryClass: TimeZoneRepository::class)]
class TimeZone
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'smallint')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 50)]
    private ?string $name;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $offset_winter = 0;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $offset_summer = 0;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $offset_string = null;

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getOffsetWinter(): ?int
    {
        return $this->offset_winter;
    }

    public function setOffsetWinter(int $offset_winter): void
    {
        $this->offset_winter = $offset_winter;
    }

    public function getOffsetSummer(): ?int
    {
        return $this->offset_summer;
    }

    public function setOffsetSummer(?int $offset_summer): void
    {
        $this->offset_summer = $offset_summer;
    }

    public function getOffsetString(): ?string
    {
        return $this->offset_string;
    }

    public function setOffsetString(?string $offset_string): void
    {
        $this->offset_string = $offset_string;
    }
}
