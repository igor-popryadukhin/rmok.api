<?php

namespace App\Entity;

use App\Repository\ContactHistoryRecentCallRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 *
 * @ORM\Entity(repositoryClass=ContactHistoryRecentCallRepository::class)
 * @ORM\Table(name="contacts_history_recent_calls", uniqueConstraints={
 *        @ORM\UniqueConstraint(columns={"project_id", "contact_id"})
 *    })
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactHistoryRecentCall
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id;

    /**
     * Проект
     *
     * @ORM\ManyToOne(targetEntity="Project")
     */
    private ?Project $project;

    /**
     * Контакт
     *
     * @ORM\ManyToOne(targetEntity="Contact")
     */
    private ?Contact $contact;

    /**
     * Ответственный.
     *
     * @ORM\ManyToOne(targetEntity="User")
     */
    private ?User $owner;

    /**
     * Группа.
     *
     * @ORM\ManyToOne(targetEntity="User")
     */
    private ?UserGroup $group;

    /**
     * Статус
     *
     * @ORM\ManyToOne(targetEntity="Status")
     */
    private ?Status $status;

    /**
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $comment;

    /**
     * Идентификатор аудиозаписи.
     *
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $audio_record_id = null;

    /**
     * Сессия, время начала действия звонка, после того как кнопка позвонить была нажата.
     *
     * @var \DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?\DateTime $session_start_time;

    /**
     * Сессия, время завершения после того как все вызовы завершены.
     *
     * @var \DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?\DateTime $session_end_time;

    /**
     * Время начала звонка, непосредственно разговор.
     *
     * @var \DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?\DateTime $call_start_time;

    /**
     * Время завершения звонка, непосредственно разговор.
     *
     * @var \DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?\DateTime $call_end_time;

    /**
     * Дата и время создания записи.
     *
     * @var \DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?\DateTime $created_at;

    /**
     * Дата и время изменения записи.
     *
     * @var \DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?\DateTime $updated_at;

    /**
     * @param \App\Entity\Project $project
     * @param \App\Entity\Contact $contact
     */
    public function __construct(Project $project, Contact $contact)
    {
        $this->project = $project;
        $this->contact = $contact;
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return \App\Entity\Project|null
     */
    public function getProject(): ?Project
    {
        return $this->project;
    }

    /**
     * @return \App\Entity\Contact|null
     */
    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    /**
     * @return \App\Entity\Status|null
     */
    public function getStatus(): ?Status
    {
        return $this->status;
    }

    /**
     * @param \App\Entity\Status|null $status
     */
    public function setStatus(?Status $status): void
    {
        $this->status = $status;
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
    public function getAudioRecordId(): ?string
    {
        return $this->audio_record_id;
    }

    /**
     * @param string|null $audio_record_id
     */
    public function setAudioRecordId(?string $audio_record_id): void
    {
        $this->audio_record_id = $audio_record_id;
    }

    /**
     * @return \DateTime|null
     */
    public function getSessionStartTime(): ?\DateTime
    {
        return $this->session_start_time;
    }

    /**
     * @param \DateTime|null $session_start_time
     */
    public function setSessionStartTime(?\DateTime $session_start_time): void
    {
        $this->session_start_time = $session_start_time;
    }

    /**
     * @return \DateTime|null
     */
    public function getSessionEndTime(): ?\DateTime
    {
        return $this->session_end_time;
    }

    /**
     * @param \DateTime|null $session_end_time
     */
    public function setSessionEndTime(?\DateTime $session_end_time): void
    {
        $this->session_end_time = $session_end_time;
    }

    /**
     * @return \DateTime|null
     */
    public function getCallStartTime(): ?\DateTime
    {
        return $this->call_start_time;
    }

    /**
     * @param \DateTime|null $call_start_time
     */
    public function setCallStartTime(?\DateTime $call_start_time): void
    {
        $this->call_start_time = $call_start_time;
    }

    /**
     * @return \DateTime|null
     */
    public function getCallEndTime(): ?\DateTime
    {
        return $this->call_end_time;
    }

    /**
     * @param \DateTime|null $call_end_time
     */
    public function setCallEndTime(?\DateTime $call_end_time): void
    {
        $this->call_end_time = $call_end_time;
    }

    /**
     * @return \DateTime|null
     */
    public function getCreatedAt(): ?\DateTime
    {
        return $this->created_at;
    }

    /**
     * @param \DateTime|null $created_at
     */
    public function setCreatedAt(?\DateTime $created_at): void
    {
        $this->created_at = $created_at;
    }

    /**
     * @return \DateTime|null
     */
    public function getUpdatedAt(): ?\DateTime
    {
        return $this->updated_at;
    }

    /**
     * @param \DateTime|null $updated_at
     */
    public function setUpdatedAt(?\DateTime $updated_at): void
    {
        $this->updated_at = $updated_at;
    }

    /**
     * @return \App\Entity\User|null
     */
    public function getOwner(): ?User
    {
        return $this->owner;
    }

    /**
     * @param \App\Entity\User|null $owner
     */
    public function setOwner(?User $owner): void
    {
        $this->owner = $owner;
    }

    /**
     * @return \App\Entity\UserGroup|null
     */
    public function getGroup(): ?UserGroup
    {
        return $this->group;
    }

    /**
     * @param \App\Entity\UserGroup|null $group
     */
    public function setGroup(?UserGroup $group): void
    {
        $this->group = $group;
    }
}
