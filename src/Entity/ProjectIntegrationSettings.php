<?php

namespace App\Entity;

use App\Repository\ProjectIntegrationSettingsRepository;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

#[ORM\Table(name: 'project_integration_settings')]
#[ORM\Entity(repositoryClass: ProjectIntegrationSettingsRepository::class)]
class ProjectIntegrationSettings implements OrganizationFilterableInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\Column(type: 'string')]
    private ?string $name;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $mainTag;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $halfTag;

    #[ORM\Column(type: 'boolean', nullable: true, options: ['default' => 0])]
    private bool $active = false;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $crossTag;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $halfCrossTag;

    #[ORM\ManyToOne(targetEntity: 'Organization')]
    private ?Organization $organization;

    #[ORM\ManyToOne(targetEntity: 'Project')]
    private ?Project $mainProject;

    #[ORM\ManyToOne(targetEntity: 'Project')]
    private ?Project $halfProject;

    #[ORM\ManyToOne(targetEntity: 'Project')]
    private ?Project $crossProject;

    #[ORM\ManyToOne(targetEntity: 'Project')]
    private ?Project $halfCrossProject;

    /**
     * Результат
     */
    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $externalProjectId;

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getMainTag(): ?string
    {
        return $this->mainTag;
    }

    public function setMainTag(?string $tagValue): void
    {
        $this->mainTag = $tagValue;
    }

    public function getHalfTag(): ?string
    {
        return $this->halfTag;
    }

    public function setHalfTag(?string $tagValue): void
    {
        $this->halfTag = $tagValue;
    }

    public function getCrossTag(): ?string
    {
        return $this->crossTag;
    }

    public function setCrossTag(?string $tagValue): void
    {
        $this->crossTag = $tagValue;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getHalfCrossTag(): ?string
    {
        return $this->halfCrossTag;
    }

    public function setHalfCrossTag(?string $tagValue): void
    {
        $this->halfCrossTag = $tagValue;
    }

    public function getExternalProjectId(): ?string
    {
        return $this->externalProjectId;
    }

    public function setExternalProjectId(?string $externalProjectId): void
    {
        $this->externalProjectId = $externalProjectId;
    }

    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    public function setOrganization(?Organization $organization): void
    {
        $this->organization = $organization;
    }

    public function getMainProject(): ?Project
    {
        return $this->mainProject;
    }

    public function setMainProject(?Project $project): void
    {
        $this->mainProject = $project;
    }

    public function getHalfProject(): ?Project
    {
        return $this->halfProject;
    }

    public function setHalfProject(?Project $project): void
    {
        $this->halfProject = $project;
    }

    public function getCrossProject(): ?Project
    {
        return $this->crossProject;
    }

    public function setCrossProject(?Project $project): void
    {
        $this->crossProject = $project;
    }

    public function getHalfCrossProject(): ?Project
    {
        return $this->halfCrossProject;
    }

    public function setHalfCrossProject(?Project $project): void
    {
        $this->halfCrossProject = $project;
    }
}
