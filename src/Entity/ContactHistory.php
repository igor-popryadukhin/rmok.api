<?php

namespace App\Entity;

use App\Repository\ContactHistoryRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'contacts_history')]
#[ORM\Index(columns: ['organization_id', 'contact_id', 'project_id'])]
#[ORM\Index(columns: ['organization_id', 'contact_id', 'project_id', 'created_at'])]
#[ORM\Index(columns: ['created_at'])]
#[ORM\Index(columns: ['missed'])]
#[ORM\Entity(repositoryClass: ContactHistoryRepository::class)]
class ContactHistory implements OrganizationFilterableInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    /**
     * Контакт, которому принадлежит запись.
     */
    #[ORM\ManyToOne(targetEntity: 'Contact', inversedBy: 'history', cascade: ['persist'], fetch: 'EAGER')]
    private ?Contact $contact;

    /**
     * Время начала звонка, непосредственно разговор.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $call_start_time = null;

    /**
     * Время завершения звонка, непосредственно разговор.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $call_end_time = null;

    /**
     * Направление звонка
     * Подробнее в классе App\DBAL\ContactCallDirectionType.
     */
    #[ORM\Column(type: 'contact_call_direction_type', nullable: true)]
    private ?string $direction;

    /**
     * Пропущенный.
     *
     * @var bool
     */
    #[ORM\Column(type: 'boolean', nullable: true, options: ['default' => 0])]
    private ?bool $missed = false;

    /**
     * Подробнее в классе App\DBAL\ContactCallOriginatorType.
     */
    #[ORM\Column(type: 'contact_call_originator_type', nullable: true)]
    private ?string $originator = null;

    /**
     * Причина.
     *
     * Подробнее в классе App\DBAL\ContactCallCauseType
     */
    #[ORM\Column(type: 'contact_call_cause_type', nullable: true, options: ['default' => 0])]
    private ?string $cause;

    /**
     * Номер телефона +79250000000.
     */
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $target = null;

    /**
     * Комментарий.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $comment = null;

    /**
     * Владелец истории (пользователь системы).
     */
    #[ORM\ManyToOne(targetEntity: 'User')]
    #[ORM\Cache('READ_ONLY')]
    private ?User $owner;

    #[ORM\ManyToOne(targetEntity: 'Organization')]
    #[ORM\Cache('READ_ONLY')]
    private ?Organization $organization = null;

    #[ORM\ManyToOne(targetEntity: 'Project')]
    #[ORM\Cache('NONSTRICT_READ_WRITE')]
    private ?Project $project;

    /**
     * Статус
     */
    #[ORM\ManyToOne(targetEntity: 'Status')]
    #[ORM\Cache('NONSTRICT_READ_WRITE')]
    private ?Status $status = null;

    /**
     * Результат
     */
    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $status_result = null;

    /**
     * Тип исторической записи
     * Подробнее в классе App\DBAL\ContactHistoryType.
     */
    #[ORM\Column(name: '`type`', type: 'contact_history_type', nullable: true)]
    private ?string $type;

    /**
     * Дата и время создания исторической записи.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $created_at;

    /**
     * ID записи аудио файла.
     */
    #[ORM\Column(type: 'string', length: 36, nullable: true)]
    private ?string $audio_recording_id = null;

    /**
     * Действие выполнено.
     * Для исключения повторного выполнения действий.
     */
    #[ORM\Column(type: 'boolean', nullable: true, options: ['default' => 0])]
    private bool $executive_action = false;

    /**
     * Автодозвон.
     */
    #[ORM\ManyToOne(targetEntity: 'Autodialer')]
    private ?Autodialer $autodialer = null;

    /**
     * ContactHistory constructor.
     */
    public function __construct(Contact $contact)
    {
        $this->contact = $contact;
        $this->created_at = new DateTime();

        $this->organization = $contact->getOrganization();
        $this->project = $contact->getProject();
        $this->owner = $contact->getOwner();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    public function getCallStartTime(): ?DateTime
    {
        return $this->call_start_time;
    }

    public function setCallStartTime(?DateTime $call_start_time): void
    {
        $this->call_start_time = $call_start_time;
    }

    public function getDirection(): ?string
    {
        return $this->direction;
    }

    public function setDirection(?string $direction): void
    {
        $this->direction = $direction;
    }

    public function isMissed(): bool
    {
        return (bool) $this->missed;
    }

    public function setMissed(bool $missed): void
    {
        $this->missed = $missed;
    }

    public function getCallEndTime(): ?DateTime
    {
        return $this->call_end_time;
    }

    public function setCallEndTime(?DateTime $call_end_time): void
    {
        $this->call_end_time = $call_end_time;
    }

    public function getTarget(): ?string
    {
        return $this->target;
    }

    public function setTarget(?string $target): void
    {
        $this->target = $target;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    /**
     * @return string|null
     */
    public function getComment()
    {
        return $this->comment;
    }

    public function setComment(?string $comment): void
    {
        $this->comment = $comment;
    }

    public function getStatusResult(): ?string
    {
        return $this->status_result;
    }

    public function setStatusResult(?string $status_result): void
    {
        $this->status_result = $status_result;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): void
    {
        $this->type = $type;
    }

    public function getCreatedAt(bool $timestamp = false): ?DateTime
    {
        return $this->created_at;
    }

    public function getAudioRecordingId(): ?string
    {
        return $this->audio_recording_id;
    }

    public function setAudioRecordingId(?string $audio_recording_id): void
    {
        $this->audio_recording_id = $audio_recording_id;
    }

    public function getStatus(): ?Status
    {
        return $this->status;
    }

    public function setStatus(?Status $status): void
    {
        $this->status = $status;
    }

    public function getOriginator(): ?string
    {
        return $this->originator;
    }

    public function setOriginator(?string $originator): void
    {
        $this->originator = $originator;
    }

    public function getCause(): ?string
    {
        return $this->cause;
    }

    public function setCause(?string $cause): void
    {
        $this->cause = $cause;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function isExecutiveAction(): bool
    {
        return $this->executive_action;
    }

    public function setExecutiveAction(bool $executive_action): void
    {
        $this->executive_action = $executive_action;
    }

    public function setOwner(?User $owner): void
    {
        $this->owner = $owner;
    }

    public function getAutodialer(): ?Autodialer
    {
        return $this->autodialer;
    }

    public function setAutodialer(?Autodialer $autodialer): void
    {
        $this->autodialer = $autodialer;
    }

    public function setProject(?Project $project): void
    {
        $this->project = $project;
    }
}
