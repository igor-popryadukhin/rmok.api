<?php

namespace App\Entity;

use App\Repository\ContactIntegrationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'contacts_integrations')]
#[ORM\UniqueConstraint(columns: ['project_id', 'user_id'])]
#[ORM\Entity(repositoryClass: ContactIntegrationRepository::class)]
class ContactIntegration implements ContactIntegrationDeletedFilterableInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    /**
     * Проект
     */
    #[ORM\ManyToOne(targetEntity: 'Project')]
    private ?Project $project;

    /**
     * Пользователь системы.
     */
    #[ORM\ManyToOne(targetEntity: 'User')]
    private ?User $user;

    /**
     * Ограничение для интеграции.
     */
    #[ORM\Column(type: 'integer', nullable: true, options: ['default' => 0])]
    private ?int $limit_contact = 0;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private bool $active = false;

    /**
     * Признак удалённой записи.
     */
    #[ORM\Column(type: 'boolean', nullable: true, options: ['default' => 0])]
    private bool $deleted = false;

    public function __construct(
        User $user,
        Project $project
    ) {
        $this->user = $user;
        $this->project = $project;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function setProject(?Project $project): void
    {
        $this->project = $project;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): void
    {
        $this->user = $user;
    }

    public function getLimitContact(): ?int
    {
        return $this->limit_contact;
    }

    public function setLimitContact(?int $limit_contact): void
    {
        $this->limit_contact = $limit_contact;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function isDeleted(): bool
    {
        return $this->deleted;
    }

    public function setDeleted(bool $deleted): void
    {
        $this->deleted = $deleted;
    }
}
