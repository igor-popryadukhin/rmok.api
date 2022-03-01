<?php

namespace App\Entity;

use App\Repository\StatisticManagerEmploymentRepository;
use DateTime;
use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 *
 * @ORM\Entity
 * @ORM\Table(name="statistics_managers_employments_types")
 */
class StatisticManagerEmploymentType
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * @ORM\Column(name="`name`", type="string")
     */
    private ?string $name;

    /**
     * Тип действия
     *
     * @ORM\Column(name="`key`", type="string", unique=true)
     */
    private ?string $key;

    /**
     * Цвет
     *
     * @ORM\Column(type="string", nullable=true, length=9)
     */
    private ?string $color;

    /**
     * Цвет
     *
     * @ORM\Column(type="integer", nullable=true, options={"default": 0})
     */
    private ?int $order = 0;



    public function __construct(User $name, string $key, string|null $color = null)
    {
        $this->name = $name;
        $this->key = $key;
        $this->color = $color;
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return \App\Entity\User|string|null
     */
    public function getName(): User|string|null
    {
        return $this->name;
    }

    /**
     * @return string|null
     */
    public function getKey(): ?string
    {
        return $this->key;
    }

    /**
     * @return string|null
     */
    public function getColor(): ?string
    {
        return $this->color;
    }

    /**
     * @param string|null $color
     */
    public function setColor(?string $color): void
    {
        $this->color = $color;
    }

    /**
     * @return int|null
     */
    public function getOrder(): ?int
    {
        return $this->order;
    }

    /**
     * @param int|null $order
     */
    public function setOrder(?int $order): void
    {
        $this->order = $order;
    }
}
