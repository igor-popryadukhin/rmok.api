<?php

namespace App\Entity;

use App\Repository\AutodialerParamsRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;

/**
 * Параметры автообзвона.
 *
 * @ORM\Entity(repositoryClass=AutodialerParamsRepository::class)
 * @ORM\Table(name="autodialers")
 */
class Autodialer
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
     * Максимальное количество попыток на один номер.
     *
     * @var int|null
     * @ORM\Column(type="integer")
     */
    private ?int $maximum_attempts = 4;

    /**
     * Общее количество совершённых вызовов.
     *
     * @var int|null
     * @ORM\Column(type="integer")
     */
    private ?int $call_count = 0;

    /**
     * Процент завершённых.
     *
     * @var float
     * @ORM\Column(type="decimal", precision=10, scale=4)
     */
    private float $completed_cases_percentage = 0;

    /**
     * Количество контактов.
     *
     * @var int|null
     * @ORM\Column(type="integer")
     */
    private ?int $contacts_count = 0;

    /**
     * Настройки повторных вызовов.
     *
     * @var \Doctrine\ORM\PersistentCollection|\Doctrine\Common\Collections\ArrayCollection
     * @ORM\OneToMany (targetEntity="AutodialerRepeatCallSettings", mappedBy="autodialer", cascade={"persist"})
     */
    private PersistentCollection|ArrayCollection $repeat_calls_settings;

    /**
     * Имя очереди предназначено для взаимодействия с очередью AMI
     *
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $queue_name = null;

    /**
     * @param \App\Entity\Project $project
     */
    public function __construct(Project $project)
    {
        $this->organization = $project->getOrganization();
        $this->project = $project;
        $this->repeat_calls_settings = new ArrayCollection();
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
     * @return \App\Entity\Project|null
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
     * @return \App\Entity\Organization|null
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

    /**
     * @return \Doctrine\Common\Collections\ArrayCollection|\Doctrine\ORM\PersistentCollection
     */
    public function getRepeatCallsSettings(): ArrayCollection|PersistentCollection
    {
        return $this->repeat_calls_settings;
    }

    /**
     * @return int|null
     */
    public function getMaximumAttempts(): ?int
    {
        return $this->maximum_attempts;
    }

    /**
     * @param int|null $maximum_attempts
     */
    public function setMaximumAttempts(?int $maximum_attempts): void
    {
        $this->maximum_attempts = $maximum_attempts;
    }

    /**
     * @return int|null
     */
    public function getCallCount(): ?int
    {
        return $this->call_count;
    }

    /**
     * @param int|null $call_count
     *
     * @return Autodialer
     */
    public function setCallCount(?int $call_count): Autodialer
    {
        $this->call_count = $call_count;
        return $this;
    }

    /**
     * @return float
     */
    public function getCompletedCasesPercentage(): float
    {
        return $this->completed_cases_percentage;
    }

    /**
     * @param float $completed_cases_percentage
     *
     * @return Autodialer
     */
    public function setCompletedCasesPercentage(float $completed_cases_percentage): Autodialer
    {
        $this->completed_cases_percentage = $completed_cases_percentage;
        return $this;
    }

    /**
     * @return int|null
     */
    public function getContactsCount(): ?int
    {
        return $this->contacts_count;
    }

    /**
     * @param int|null $contacts_count
     *
     * @return Autodialer
     */
    public function setContactsCount(?int $contacts_count): Autodialer
    {
        $this->contacts_count = $contacts_count;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getQueueName(): ?string
    {
        return $this->queue_name;
    }

    /**
     * @param string|null $queue_name
     *
     * @return Autodialer
     */
    public function setQueueName(?string $queue_name): Autodialer
    {
        $this->queue_name = $queue_name;
        return $this;
    }
}
