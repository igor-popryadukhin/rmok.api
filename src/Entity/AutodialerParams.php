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
     * Количество линий из расчета на одного оператора.
     *
     * @var int|null
     * @ORM\Column(type="integer")
     */
    private ?int $count_of_call_lines = 1;

    /**
     * Количество минут, через которое следует перезвонить лиду, если его звонок был сброшен
     *
     * @var int|null
     * @ORM\Column(type="integer")
     */
    private ?int $call_back_in_minutes = 10;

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

    /**
     * @return int|null
     */
    public function getCountOfCallLines(): ?int
    {
        return $this->count_of_call_lines;
    }

    /**
     * @param int|null $count_of_call_lines
     */
    public function setCountOfCallLines(?int $count_of_call_lines): void
    {
        $this->count_of_call_lines = $count_of_call_lines;
    }

    /**
     * @return int|null
     */
    public function getCallBackInMinutes(): ?int
    {
        return $this->call_back_in_minutes;
    }

    /**
     * @param int|null $call_back_in_minutes
     */
    public function setCallBackInMinutes(?int $call_back_in_minutes): void
    {
        $this->call_back_in_minutes = $call_back_in_minutes;
    }
}
