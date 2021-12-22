<?php

namespace App\Entity;

use App\Repository\ScenarioRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

/**
 * Сценарии для операторов
 *
 * @ORM\Entity(repositoryClass=ScenarioRepository::class)
 * @ORM\Table(name="scenarios")
 */
class Scenario
{

    /**
     * @var int|null
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id;

    /**
     * Имя сценария
     *
     * @ORM\Column(type="string", length=100)
     */
    private ?string $name;

    /**
     * Сценарий
     *
     * @var string|null
     * @ORM\Column(type="text")
     */
    private ?string $scenario;

    /**
     * Дата и время создания сценария
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $created_at;

    /**
     * Дата и время обновления сценария
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $updated_at = null;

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
    public function getScenario(): ?string
    {
        return $this->scenario;
    }

    /**
     * @param string|null $scenario
     */
    public function setScenario(?string $scenario): void
    {
        $this->scenario = $scenario;
    }

    /**
     * @param bool $timestamp
     *
     * @return DateTime|int|null
     */
    public function getCreatedAt(bool $timestamp = false): DateTime|int|null
    {
        if ($timestamp and $this->created_at instanceof DateTime) {
            return $this->created_at->getTimestamp();
        }
        return $this->created_at;
    }

    /**
     * @param DateTime $created_at
     */
    public function setCreatedAt(DateTime $created_at): void
    {
        $this->created_at = $created_at;
    }

    /**
     * @param bool $timestamp
     *
     * @return DateTime|int|null
     */
    public function getUpdatedAt(bool $timestamp = false): DateTime|int|null
    {
        if ($timestamp and $this->updated_at instanceof DateTime) {
            return $this->updated_at->getTimestamp();
        }
        return $this->updated_at;
    }

    /**
     * @param DateTime|null $updated_at
     */
    public function setUpdatedAt(?DateTime $updated_at): void
    {
        $this->updated_at = $updated_at;
    }
}
