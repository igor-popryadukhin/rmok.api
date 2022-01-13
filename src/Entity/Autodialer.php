<?php

namespace App\Entity;

use App\DBAL\AutodialerProcessStatusType;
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
    private ?string $status = AutodialerProcessStatusType::READY;

    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization")
     */
    private ?Organization $organization;

    /**
     * @ORM\OneToMany (targetEntity="AutodialerCall", mappedBy="autodialer", fetch="EXTRA_LAZY")
     */
    private ArrayCollection|PersistentCollection $calls;

    /**
     * @ORM\OneToMany(targetEntity="AutodialerOperator", mappedBy="autodialer", fetch="EXTRA_LAZY")
     */
    private ArrayCollection|PersistentCollection $operators;


    /**
     * Режим работы.
     * Возможные варианты predictive или progressive
     *
     * @var string|null
     * @ORM\Column(type="autodialer_mode_type")
     */
    private ?string $mode = "progressive";

    /**
     * Количество линий.
     * Количество одновременных звонков.
     * Используйте максимальное значение, чтобы быстро обзвонить базу.
     * Или настройте меньшее значение, если будете использовать перевод на сотрудника.
     * Это позволит сократить время ожидания заинтересованных клиентов и снизить потерянные вызовы.
     *
     * @var int|null
     * @ORM\Column(type="integer")
     */
    private ?int $max_calls_number = 1;

    /**
     * Количество доступных линий.
     *
     * @var int|null
     * @ORM\Column(type="integer")
     */
    private ?int $available_lines = 0;

    /**
     * Время дозвона в секундах.
     *
     * @var int|null
     * @ORM\Column(type="integer")
     */
    private ?int $pickup_timeout = 10;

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
     * Сценарий
     *
     * @var Scenario|null
     * @ORM\ManyToOne(targetEntity="Scenario")
     */
    private ?Scenario $scenario;

    /**
     * @var string|null
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $description;

    /**
     * @param \App\Entity\Project $project
     */
    public function __construct(Project $project)
    {
        $this->organization = $project->getOrganization();
        $this->project = $project;
        $this->calls = new ArrayCollection();
        $this->repeat_calls_settings = new ArrayCollection();
        $this->operators = new ArrayCollection();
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
    public function getMaxCallsNumber(): ?int
    {
        return $this->max_calls_number;
    }

    /**
     * @param int $max_calls_number
     */
    public function setMaxCallsNumber(int $max_calls_number): void
    {
        $this->max_calls_number = $max_calls_number;
    }

    /**
     * @return int|null
     */
    public function getPickupTimeout(): ?int
    {
        return $this->pickup_timeout;
    }

    /**
     * @param int|null $pickup_timeout
     */
    public function setPickupTimeout(?int $pickup_timeout): void
    {
        $this->pickup_timeout = $pickup_timeout;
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

    /**
     * @return Scenario|null
     */
    public function getScenario(): ?Scenario
    {
        return $this->scenario;
    }

    /**
     * @param Scenario|null $scenario
     */
    public function setScenario(?Scenario $scenario): void
    {
        $this->scenario = $scenario;
    }

    /**
     * @return int|null
     */
    public function getAvailableLines(): ?int
    {
        return $this->available_lines;
    }

    /**
     * @param int|null $available_lines
     */
    public function setAvailableLines(?int $available_lines): void
    {
        $this->available_lines = $available_lines;
    }

    /**
     * @return \Doctrine\Common\Collections\ArrayCollection|\Doctrine\ORM\PersistentCollection
     */
    public function getCalls(): ArrayCollection|PersistentCollection
    {
        return $this->calls;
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

    /**
     * @return \Doctrine\Common\Collections\ArrayCollection|\Doctrine\ORM\PersistentCollection
     */
    public function getOperators(): ArrayCollection|PersistentCollection
    {
        return $this->operators;
    }
}
