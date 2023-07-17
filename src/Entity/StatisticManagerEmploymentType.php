<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'statistics_managers_employments_types')]
#[ORM\Entity]
class StatisticManagerEmploymentType
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: '`name`', type: 'string')]
    private ?string $name;

    /**
     * Тип действия.
     */
    #[ORM\Column(name: '`key`', type: 'string', unique: true)]
    private ?string $key;

    /**
     * Цвет
     */
    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $color;

    /**
     * Цвет
     */
    #[ORM\Column(type: 'smallint', options: ['default' => 0])]
    private ?int $priority = 0;

    public function __construct(string $name, string $key, string|null $color = null)
    {
        $this->name = $name;
        $this->key = $key;
        $this->color = $color;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return User|string|null
     */
    public function getName(): User|string|null
    {
        return $this->name;
    }

    public function getKey(): ?string
    {
        return $this->key;
    }

    public function getColor(): ?string
    {
        return $this->color;
    }

    public function setColor(?string $color): void
    {
        $this->color = $color;
    }

    public function getPriority(): ?int
    {
        return $this->priority;
    }

    public function setPriority(?int $priority): void
    {
        $this->priority = $priority;
    }
}
