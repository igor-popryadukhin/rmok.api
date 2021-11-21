<?php

namespace Src\Entity;

use Doctrine\ORM\Mapping as ORM;
use Src\Repository\AutodialerParamsRepository;

/**
 * Параметры автообзвона.
 *
 * @ORM\Entity(repositoryClass=AutodialerParamsRepository::class)
 * @ORM\Table(name="autodialer_params")
 */
class AutodialerParams
{

    /**
     * @var int|null
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id;

    /**
     * Проект
     *
     * @var Project|null
     * @ORM\ManyToOne(targetEntity="Project")
     */
    private ?Project $project;

    /**
     * Текущий статус, возможные варианты process, ready
     *
     * @var string|null
     * @ORM\Column(type="autodialer_process_status_type")
     */
    private ?string $status;

    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization")
     */
    private ?Organization $organization;

    /**
     * Режим работы.
     * Возможные варианты predictive или progressive
     *
     * @var string|null
     * @ORM\Column(type="autodialer_mode_type")
     */
    private ?string $mode = "progressive";

    /**
     * @param \Src\Entity\Project $project
     */
    public function __construct(Project $project)
    {
        $this->organization = $project->getOrganization();
        $this->project = $project;
    }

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
        return $this->project->getName();
    }

    /**
     * @return \Src\Entity\Project|null
     */
    public function getProject(): ?Project
    {
        return $this->project;
    }

    /**
     * @return string|null
     */
    public function getStatus(): ?string
    {
        return $this->status;
    }

    /**
     * @param string|null $status
     */
    public function setStatus(?string $status): void
    {
        $this->status = $status;
    }

    /**
     * @return string|null
     */
    public function getMode(): ?string
    {
        return $this->mode;
    }

    /**
     * @param string|null $mode
     */
    public function setMode(?string $mode): void
    {
        $this->mode = $mode;
    }

    /**
     * @return \Src\Entity\Organization|null
     */
    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }
}
