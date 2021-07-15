<?php

namespace Src\Entity;

use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Src\Repository\ContactHistoryRepository;

/**
 * @ORM\Entity(repositoryClass=ProjectIntegrationSettingsRepository::class)
 * @ORM\Table(name="project_integration_settings")
 */
class ProjectIntegrationSettings implements OrganizationFilterableInterface
{

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $name;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $mainTag;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $halfTag;


    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default": 0})
     */
    private bool $active = false;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $crossTag;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $halfCrossTag;


    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization")
     */
    private ?Organization $organization;

    /**
     * @var Project|null
     * @ORM\ManyToOne(targetEntity="Project")
     */
    private ?Project $mainProject;

    /**
     * @var Project|null
     * @ORM\ManyToOne(targetEntity="Project")
     */
    private ?Project $halfProject;

    /**
     * @var Project|null
     * @ORM\ManyToOne(targetEntity="Project")
     */
    private ?Project $crossProject;


    /**
     * @var Project|null
     * @ORM\ManyToOne(targetEntity="Project")
     */
    private ?Project $halfCrossProject;

    /**
     * Результат
     *
     * @ORM\Column(type="string", length=100, nullable=true)
     */
    private ?string $externalProjectId;


    /**
     * @return mixed
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * @param int $id
     */
    public function setId(int $id): void
    {
        $this->id = $id;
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
    public function getMainTag(): ?string
    {
        return $this->mainTag;
    }

    /**
     * @param string|null $tagValue
     */
    public function setMainTag(?string $tagValue): void
    {
        $this->mainTag = $tagValue;
    }


    /**
     * @return string|null
     */
    public function getHalfTag(): ?string
    {
        return $this->halfTag;
    }

    /**
     * @param string|null $tagValue
     */
    public function setHalfTag(?string $tagValue): void
    {
        $this->halfTag = $tagValue;
    }

    /**
     * @return string|null
     */
    public function getCrossTag(): ?string
    {
        return $this->crossTag;
    }

    /**
     * @param string|null $tagValue
     */
    public function setCrossTag(?string $tagValue): void
    {
        $this->crossTag = $tagValue;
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
     * @return string|null
     */
    public function getHalfCrossTag(): ?string
    {
        return $this->halfCrossTag;
    }

    /**
     * @param string|null $tagValue
     */
    public function setHalfCrossTag(?string $tagValue): void
    {
        $this->halfCrossTag = $tagValue;
    }


    /**
     * @return string|null
     */
    public function getExternalProjectId(): ?string
    {
        return $this->externalProjectId;
    }

    /**
     * @param string|null $externalProjectId
     */
    public function setExternalProjectId(?string $externalProjectId): void
    {
        $this->externalProjectId = $externalProjectId;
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
     * @return Project|null
     */
    public function getMainProject(): ?Project
    {
        return $this->mainProject;
    }

    /**
     * @param Project|null $project
     */
    public function setMainProject(?Project $project): void
    {
        $this->mainProject = $project;
    }

    /**
     * @return Project|null
     */
    public function getHalfProject(): ?Project
    {
        return $this->halfProject;
    }

    /**
     * @param Project|null $project
     */
    public function setHalfProject(?Project $project): void
    {
        $this->halfProject = $project;
    }


    /**
     * @return Project|null
     */
    public function getCrossProject(): ?Project
    {
        return $this->crossProject;
    }

    /**
     * @param Project|null $project
     */
    public function setCrossProject(?Project $project): void
    {
        $this->crossProject = $project;
    }

    /**
     * @return Project|null
     */
    public function getHalfCrossProject(): ?Project
    {
        return $this->halfCrossProject;
    }

    /**
     * @param Project|null $project
     */
    public function setHalfCrossProject(?Project $project): void
    {
        $this->halfCrossProject = $project;
    }

}
