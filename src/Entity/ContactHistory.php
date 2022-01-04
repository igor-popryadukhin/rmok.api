<?php

namespace App\Entity;

use DateTime;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\ContactHistoryRepository;

/**
 * @ORM\Entity(repositoryClass=ContactHistoryRepository::class)
 * @ORM\Table(name="contacts_history", indexes={
 *     @ORM\Index(columns={"organization_id", "contact_id", "project_id"}),
 *     @ORM\Index(columns={"organization_id", "contact_id", "project_id", "created_at"})
 * })
 */
class ContactHistory implements OrganizationFilterableInterface
{

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * Контакт, которому принадлежит запись.
     *
     * @var Contact|null
     * @ORM\ManyToOne(targetEntity="Contact", inversedBy="history", cascade={"persist"}, fetch="EAGER")
     * @ORM\Cache("NONSTRICT_READ_WRITE")
     */
    private ?Contact $contact;

    /**
     * Сессия, время начала действия звонка, после того как кнопка позвонить была нажата.
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $session_start_time;

    /**
     * Сессия, время завершения после того как все вызовы завершены.
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $session_end_time;

    /**
     * Время начала звонка, непосредственно разговор.
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $call_start_time;

    /**
     * Время завершения звонка, непосредственно разговор.
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $call_end_time;

    /**
     * Направление звонка
     * Подробнее в классе App\DBAL\ContactCallDirectionType
     *
     * @var string|null
     * @ORM\Column(type="contact_call_direction_type", nullable=true)
     */
    private ?string $direction;

    /**
     * Подробнее в классе App\DBAL\ContactCallOriginatorType
     *
     * @var string|null
     * @ORM\Column(type="contact_call_originator_type", nullable=true)
     */
    private ?string $originator;

    /**
     * Причина
     *
     * Подробнее в классе App\DBAL\ContactCallCauseType
     *
     * @var string|null
     * @ORM\Column(type="contact_call_cause_type", nullable=true, options={"default": 0})
     */
    private ?string $cause;

    /**
     * Номер телефона +79250000000
     *
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $target;

    /**
     * Комментарий
     *
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $comment;

    /**
     * Владелец истории (пользователь системы)
     *
     * @var User|null
     * @ORM\ManyToOne(targetEntity="User")
     * @ORM\Cache("READ_ONLY")
     */
    private ?User $owner;

    /**
     * Создатель записи (пользователь системы)
     *
     * @var User|null
     * @ORM\ManyToOne(targetEntity="User")
     * @ORM\Cache("READ_ONLY")
     */
    private ?User $creator;

    /**
     * Группа владельца истории.
     *
     * @var UserGroup|null
     * @ORM\ManyToOne(targetEntity="UserGroup")
     * @ORM\Cache("READ_ONLY")
     */
    private ?UserGroup $user_group;

    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization")
     * @ORM\Cache("READ_ONLY")
     */
    private ?Organization $organization;

    /**
     * @var Project|null
     * @ORM\ManyToOne(targetEntity="Project")
     * @ORM\Cache("NONSTRICT_READ_WRITE")
     */
    private ?Project $project;

    /**
     * Статус
     *
     * @ORM\ManyToOne(targetEntity="Status")
     * @ORM\Cache("NONSTRICT_READ_WRITE")
     */
    private ?Status $status = null;

    /**
     * Результат
     *
     * @ORM\Column(type="string", length=100, nullable=true)
     */
    private ?string $status_result;

    /**
     * Цвет статуса (Цвет задаётся на этапе создания статусов в проекте)
     *
     * @ORM\Column(type="string", length=9, nullable=true)
     */
    private ?string $status_color;

    /**
     * Тип исторической записи
     * Подробнее в классе App\DBAL\ContactHistoryType
     *
     * @ORM\Column(name="`type`", type="contact_history_type", nullable=true)
     */
    private ?string $type;

    /**
     * Дата и время создания исторической записи
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $created_at;

    /**
     * ID записи аудио файла
     *
     * @var string|null
     * @ORM\Column(type="string", length=36, nullable=true)
     */
    private ?string $audio_recording_id;

    /**
     * Действие выполнено.
     * Для исключения повторного выполнения действий.
     *
     * @ORM\Column(type="boolean", nullable=true, options={"default": 0})
     */
    private bool $executive_action = false;

    /**
     * Флаг исполненного веб-хук.
     * Что-бы не выполнять повторный вызов конечной точки.
     * @deprecated В будущих обновлениях будет удалена.
     * @ORM\Column(type="boolean", nullable=true, options={"default": 0})
     */
    private bool $executive_webhook = false;

    /**
     * ContactHistory constructor.
     */
    public function __construct()
    {
        $this->call_start_time = new DateTime();
        $this->call_end_time = new DateTime();
        $this->created_at = new DateTime();
    }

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
     * @return Contact|null
     */
    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    /**
     * @param Contact|null $contact
     */
    public function setContact(?Contact $contact): void
    {
        $this->contact = $contact;
    }

    /**
     * @return DateTime|null
     */
    public function getCallStartTime(): ?DateTime
    {
        return $this->call_start_time;
    }

    /**
     * @param DateTime|null $call_start_time
     */
    public function setCallStartTime(?DateTime $call_start_time): void
    {
        $this->call_start_time = $call_start_time;
    }

    /**
     * @return string|null
     */
    public function getDirection(): ?string
    {
        return $this->direction;
    }

    /**
     * @param string|null $direction
     */
    public function setDirection(?string $direction): void
    {
        $this->direction = $direction;
    }

    /**
     * @return DateTime|null
     */
    public function getCallEndTime(): ?DateTime
    {
        return $this->call_end_time;
    }

    /**
     * @param DateTime|null $call_end_time
     */
    public function setCallEndTime(?DateTime $call_end_time): void
    {
        $this->call_end_time = $call_end_time;
    }

    /**
     * @return string|null
     */
    public function getTarget(): ?string
    {
        return $this->target;
    }

    /**
     * @param string|null $target
     */
    public function setTarget(?string $target): void
    {
        $this->target = $target;
    }

    /**
     * @return User|null
     */
    public function getOwner(): ?User
    {
        return $this->owner;
    }

    /**
     * @param User|null $owner
     */
    public function setOwner(?User $owner): void
    {
        $this->owner = $owner;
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
     * @return string|null
     */
    public function getComment(): ?string
    {
        return $this->comment;
    }

    /**
     * @param string|null $comment
     */
    public function setComment(?string $comment): void
    {
        $this->comment = $comment;
    }

    /**
     * @return string|null
     */
    public function getStatusResult(): ?string
    {
        return $this->status_result;
    }

    /**
     * @param string|null $status_result
     */
    public function setStatusResult(?string $status_result): void
    {
        $this->status_result = $status_result;
    }

    /**
     * @return string|null
     */
    public function getType(): ?string
    {
        return $this->type;
    }

    /**
     * @param string|null $type
     */
    public function setType(?string $type): void
    {
        $this->type = $type;
    }

    /**
     * @return DateTime|null
     */
    public function getSessionStartTime(): ?DateTime
    {
        return $this->session_start_time;
    }

    /**
     * @param DateTime|null $session_start_time
     */
    public function setSessionStartTime(?DateTime $session_start_time): void
    {
        $this->session_start_time = $session_start_time;
    }

    /**
     * @return DateTime|null
     */
    public function getSessionEndTime(): ?DateTime
    {
        return $this->session_end_time;
    }

    /**
     * @param DateTime|null $session_end_time
     */
    public function setSessionEndTime(?DateTime $session_end_time): void
    {
        $this->session_end_time = $session_end_time;
    }

    /**
     * @param bool $timestamp
     *
     * @return DateTime|integer
     */
    public function getCreatedAt(bool $timestamp = false)
    {
        if ($timestamp and $this->created_at instanceof DateTime) {
            return $this->created_at->getTimestamp();
        }
        return $this->created_at;
    }

    /**
     * @return string|null
     */
    public function getStatusColor(): ?string
    {
        return $this->status_color;
    }

    /**
     * @param string|null $status_color
     */
    public function setStatusColor(?string $status_color): void
    {
        $this->status_color = $status_color;
    }

    /**
     * @return string|null
     */
    public function getAudioRecordingId(): ?string
    {
        return $this->audio_recording_id;
    }

    /**
     * @param string|null $audio_recording_id
     */
    public function setAudioRecordingId(?string $audio_recording_id): void
    {
        $this->audio_recording_id = $audio_recording_id;
    }

    /**
     * @return Status|null
     */
    public function getStatus(): ?Status
    {
        return $this->status;
    }

    /**
     * @param Status|null $status
     */
    public function setStatus(?Status $status): void
    {
        $this->status = $status;
    }

    /**
     * @return string|null
     */
    public function getOriginator(): ?string
    {
        return $this->originator;
    }

    /**
     * @param string|null $originator
     */
    public function setOriginator(?string $originator): void
    {
        $this->originator = $originator;
    }

    /**
     * @return string|null
     */
    public function getCause(): ?string
    {
        return $this->cause;
    }

    /**
     * @param string|null $cause
     */
    public function setCause(?string $cause): void
    {
        $this->cause = $cause;
    }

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
    public function getCreator(): ?User
    {
        return $this->creator;
    }

    /**
     * @param User|null $creator
     */
    public function setCreator(?User $creator): void
    {
        $this->creator = $creator;
    }

    /**
     * @return bool
     */
    public function isExecutiveAction(): bool
    {
        return $this->executive_action;
    }

    /**
     * @param bool $executive_action
     */
    public function setExecutiveAction(bool $executive_action): void
    {
        $this->executive_action = $executive_action;
    }

    /**
     * @deprecated В будущих обновлениях будет удалена.
     * @return bool
     */
    public function isExecutiveWebhook(): bool
    {
        return $this->executive_webhook;
    }

    /**
     * @deprecated В будущих обновлениях будет удалена.
     * @param bool $executive_webhook
     */
    public function setExecutiveWebhook(bool $executive_webhook): void
    {
        $this->executive_webhook = $executive_webhook;
    }

    /**
     * @return UserGroup|null
     */
    public function getUserGroup(): ?UserGroup
    {
        return $this->user_group;
    }

    /**
     * @param UserGroup|null $user_group
     */
    public function setUserGroup(?UserGroup $user_group): void
    {
        $this->user_group = $user_group;
    }

}
