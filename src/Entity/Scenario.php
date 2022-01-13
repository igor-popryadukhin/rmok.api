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
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization", fetch="LAZY")
     * @ORM\Cache("NONSTRICT_READ_WRITE")
     */
    private ?Organization $organization;

    /**
     * Имя сценария
     *
     * @ORM\Column(type="string", length=100)
     */
    private ?string $name;

    /**
     * Описание
     *
     * @var string|null
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $description = null;

    /**
     * Сценарий
     *
     * @var string|null
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $content = null;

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
     * Время удаления сценария
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $deleted_at;

    public function __construct(Organization $organization)
    {
        $this->organization = $organization;
        $this->created_at = new DateTime();
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return \App\Entity\Organization|null
     */
    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    /**
     * @param Organization|null $organization
     */
    public function setOrganization(?Organization $organization): void
    {
        $this->organization = $organization;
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
    public function getContent(): ?string
    {
        return $this->content;
    }

    /**
     * @param string|null $content
     */
    public function setContent(?string $content): void
    {
        $this->content = $content;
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

    /**
     * @return bool
     */
    public function isDeletedAt(): bool
    {
        return $this->deleted_at instanceof DateTime;
    }

    /**
     * Удаление сценария.
     * Фактически будет выставлена дата удаления.
     * Не забудь выполнить flush.
     */
    public function delete(): void
    {
        $this->setDeletedAt(new DateTime());
    }

    /**
     * @param DateTime|null $deleted_at
     */
    public function setDeletedAt(?DateTime $deleted_at): void
    {
        $this->deleted_at = $deleted_at;
    }

    /**
     * @return string|null
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }

    /**
     * @param string|null $description
     */
    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }
}
