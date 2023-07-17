<?php

namespace App\Entity;

use App\DBAL\AutodialerProcessStatusType;
use App\Repository\AutodialerRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;

/**
 * Параметры автообзвона.
 */
#[ORM\Table(name: 'autodialers')]
#[ORM\Entity(repositoryClass: AutodialerRepository::class)]
class Autodialer
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    /**
     * Наименование автодозвона.
     */
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $name;

    /**
     * Проект
     */
    #[ORM\ManyToOne(targetEntity: 'Project')]
    private ?Project $project;

    /**
     * Текущий статус, возможные варианты process, ready.
     */
    #[ORM\Column(type: 'autodialer_process_status_type')]
    private ?string $status = AutodialerProcessStatusType::READY;

    #[ORM\ManyToOne(targetEntity: 'Organization')]
    private ?Organization $organization;

    #[ORM\OneToMany(targetEntity: 'AutodialerCall', mappedBy: 'autodialer', fetch: 'EXTRA_LAZY')]
    private ArrayCollection|PersistentCollection $calls;

    #[ORM\OneToMany(targetEntity: 'AutodialerOperator', mappedBy: 'autodialer', fetch: 'EXTRA_LAZY')]
    private ArrayCollection|PersistentCollection $operators;

    /**
     * Режим работы.
     * Возможные варианты predictive или progressive.
     */
    #[ORM\Column(type: 'autodialer_mode_type')]
    private ?string $mode = 'progressive';

    /**
     * Количество линий.
     * Количество одновременных звонков.
     * Используйте максимальное значение, чтобы быстро обзвонить базу.
     * Или настройте меньшее значение, если будете использовать перевод на сотрудника.
     * Это позволит сократить время ожидания заинтересованных клиентов и снизить потерянные вызовы.
     */
    #[ORM\Column(type: 'integer')]
    private ?int $max_calls_number = 1;

    /**
     * Количество доступных линий.
     */
    #[ORM\Column(type: 'integer')]
    private ?int $available_lines = 0;

    /**
     * Время дозвона в секундах.
     */
    #[ORM\Column(type: 'integer')]
    private ?int $pickup_timeout = 10;

    /**
     * Максимальное количество попыток на один номер.
     */
    #[ORM\Column(type: 'integer')]
    private ?int $maximum_attempts = 4;

    /**
     * Общее количество совершённых вызовов.
     */
    #[ORM\Column(type: 'integer')]
    private ?int $call_count = 0;

    /**
     * Процент завершённых.
     */
    #[ORM\Column(type: 'decimal', precision: 10, scale: 4)]
    private float $completed_cases_percentage = 0;

    /**
     * Количество контактов.
     */
    #[ORM\Column(type: 'integer')]
    private ?int $contacts_count = 0;

    /**
     * Настройки повторных вызовов.
     */
    #[ORM\OneToMany(targetEntity: 'AutodialerCallResultProcessingRule', mappedBy: 'autodialer', cascade: ['persist'])]
    private PersistentCollection|ArrayCollection $calls_processing_rules;

    /**
     * Имя очереди предназначено для взаимодействия с очередью AMI.
     */
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $queue_name = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description;

    public function __construct(
        string $name,
        Project $project
    ) {
        $this->name = $name;
        $this->organization = $project->getOrganization();
        $this->project = $project;
        $this->calls = new ArrayCollection();
        $this->calls_processing_rules = new ArrayCollection();
        $this->operators = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): void
    {
        $this->status = $status;
    }

    public function getMode(): ?string
    {
        return $this->mode;
    }

    public function setMode(?string $mode): void
    {
        $this->mode = $mode;
    }

    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    public function getMaxCallsNumber(): ?int
    {
        return $this->max_calls_number;
    }

    public function setMaxCallsNumber(int $max_calls_number): void
    {
        $this->max_calls_number = $max_calls_number;
    }

    public function getPickupTimeout(): ?int
    {
        return $this->pickup_timeout;
    }

    public function setPickupTimeout(?int $pickup_timeout): void
    {
        $this->pickup_timeout = $pickup_timeout;
    }

    public function getCallsProcessingrules(): ArrayCollection|PersistentCollection
    {
        return $this->calls_processing_rules;
    }

    public function getMaximumAttempts(): ?int
    {
        return $this->maximum_attempts;
    }

    public function setMaximumAttempts(?int $maximum_attempts): void
    {
        $this->maximum_attempts = $maximum_attempts;
    }

    public function getCallCount(): ?int
    {
        return $this->call_count;
    }

    public function setCallCount(?int $call_count): Autodialer
    {
        $this->call_count = $call_count;

        return $this;
    }

    public function getCompletedCasesPercentage(): float
    {
        return $this->completed_cases_percentage;
    }

    public function setCompletedCasesPercentage(float $completed_cases_percentage): Autodialer
    {
        $this->completed_cases_percentage = $completed_cases_percentage;

        return $this;
    }

    public function getContactsCount(): ?int
    {
        return $this->contacts_count;
    }

    public function setContactsCount(?int $contacts_count): Autodialer
    {
        $this->contacts_count = $contacts_count;

        return $this;
    }

    public function getQueueName(): ?string
    {
        return $this->queue_name;
    }

    public function setQueueName(?string $queue_name): Autodialer
    {
        $this->queue_name = $queue_name;

        return $this;
    }

    public function getAvailableLines(): ?int
    {
        return $this->available_lines;
    }

    public function setAvailableLines(?int $available_lines): void
    {
        $this->available_lines = $available_lines;
    }

    public function getCalls(): ArrayCollection|PersistentCollection
    {
        return $this->calls;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getOperators(): ArrayCollection|PersistentCollection
    {
        return $this->operators;
    }

    public function setProject(?Project $project): void
    {
        $this->project = $project;
    }
}
