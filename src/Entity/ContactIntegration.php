<?php

namespace Src\Entity;

use Doctrine\ORM\Mapping as ORM;
use Src\Repository\ContactIntegrationRepository;

/**
 * @ORM\Entity (repositoryClass=ContactIntegrationRepository::class)
 * @ORM\Table (name="contacts_integrations",
 *     uniqueConstraints={@ORM\UniqueConstraint(columns={"project_id", "user_id"})}
 * )
 */
class ContactIntegration implements OrganizationFilterableInterface, ContactIntegrationDeletedFilterableInterface
{
    /**
     *
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column (type="bigint")
     */
    private ?int $id;

    /**
     * Проект
     *
     * @ORM\ManyToOne (targetEntity="Project")
     */
    private ?Project $project;

    /**
     * Пользователь системы
     *
     * @ORM\ManyToOne (targetEntity="User")
     */
    private ?User $user;

    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization", fetch="LAZY")
     */
    private ?Organization $organization;

    /**
     * Ограничение для интеграции.
     *
     * @ORM\Column (type="integer", nullable=true, options={"default": 0})
     */
    private ?int $limit_contact = 0;

    /**
     * @ORM\Column (type="boolean", nullable=true)
     */
    private bool $active = false;

    /**
     * Признак удалённой записи.
     *
     * @var bool
     * @ORM\Column(type="boolean", nullable=true, options={"default": 0})
     */
    private bool $deleted = false;

    /**
     * @return Project|null
     */
    public function getProject(): ?Project
    {
        return $this->project;
    }

    /**
     * @param Project|null $project
     */
    public function setProject(?Project $project): void
    {
        $this->project = $project;
    }

    /**
     * @return User|null
     */
    public function getUser(): ?User
    {
        return $this->user;
    }

    /**
     * @param User|null $user
     */
    public function setUser(?User $user): void
    {
        $this->user = $user;
    }

    /**
     * @return int|null
     */
    public function getLimitContact(): ?int
    {
        return $this->limit_contact;
    }

    /**
     * @param int|null $limit_contact
     */
    public function setLimitContact(?int $limit_contact): void
    {
        $this->limit_contact = $limit_contact;
    }

    /**
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * @param bool $active
     */
    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    /**
     * @return Organization|null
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
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return bool
     */
    public function isDeleted(): bool
    {
        return $this->deleted;
    }

    /**
     * @param bool $deleted
     */
    public function setDeleted(bool $deleted): void
    {
        $this->deleted = $deleted;
    }
}
