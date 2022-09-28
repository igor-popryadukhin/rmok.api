<?php

namespace App\Entity;

use App\Repository\ScenarioRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * Сценарии для операторов.
 */
#[ORM\Table(name: 'scenarios')]
#[ORM\Entity(repositoryClass: ScenarioRepository::class)]
class Scenario
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: 'Organization', fetch: 'LAZY')]
    #[ORM\Cache('NONSTRICT_READ_WRITE')]
    private ?Organization $organization;

    /**
     * Имя сценария.
     */
    #[ORM\Column(type: 'string', length: 100)]
    private ?string $name;

    /**
     * Описание.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    /**
     * Сценарий.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $content = null;

    /**
     * Дата и время создания сценария.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $created_at;

    /**
     * Дата и время обновления сценария.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $updated_at = null;

    /**
     * Время удаления сценария.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $deleted_at;

    public function __construct(Organization $organization)
    {
        $this->organization = $organization;
        $this->created_at = new DateTime();
    }

    /**
     * @return Uuid|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    public function setOrganization(?Organization $organization): void
    {
        $this->organization = $organization;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(?string $content): void
    {
        $this->content = $content;
    }

    public function getCreatedAt(bool $timestamp = false): DateTime|int|null
    {
        if ($timestamp and $this->created_at instanceof DateTime) {
            return $this->created_at->getTimestamp();
        }

        return $this->created_at;
    }

    public function setCreatedAt(DateTime $created_at): void
    {
        $this->created_at = $created_at;
    }

    public function getUpdatedAt(bool $timestamp = false): DateTime|int|null
    {
        if ($timestamp and $this->updated_at instanceof DateTime) {
            return $this->updated_at->getTimestamp();
        }

        return $this->updated_at;
    }

    public function setUpdatedAt(?DateTime $updated_at): void
    {
        $this->updated_at = $updated_at;
    }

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

    public function setDeletedAt(?DateTime $deleted_at): void
    {
        $this->deleted_at = $deleted_at;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }
}
