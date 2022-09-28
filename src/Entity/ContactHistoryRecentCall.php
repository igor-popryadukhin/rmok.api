<?php

namespace App\Entity;

use App\Repository\ContactHistoryRecentCallRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

/**
 * Результат последнего вызова.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
#[ORM\Table(name: 'contacts_history_recent_calls')]
#[ORM\Index(columns: ['created_at'])]
#[ORM\UniqueConstraint(columns: ['project_id', 'contact_id'])]
#[ORM\Entity(repositoryClass: ContactHistoryRecentCallRepository::class)]
class ContactHistoryRecentCall
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    /**
     * Проект
     */
    #[ORM\ManyToOne(targetEntity: 'Project')]
    private ?Project $project;

    /**
     * Контакт
     */
    #[ORM\ManyToOne(targetEntity: 'Contact')]
    private ?Contact $contact;

    /**
     * Ответственный.
     */
    #[ORM\ManyToOne(targetEntity: 'User')]
    private ?User $owner;

    /**
     * Статус
     */
    #[ORM\ManyToOne(targetEntity: 'Status')]
    private ?Status $status = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $comment = null;

    /**
     * Идентификатор аудиозаписи.
     */
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $audio_record_id = null;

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
     * Дата и время создания записи.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $created_at = null;

    /**
     * Дата и время изменения записи.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $updated_at = null;

    public function __construct(Project $project, Contact $contact)
    {
        $this->project = $project;
        $this->contact = $contact;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    public function getStatus(): ?Status
    {
        return $this->status;
    }

    public function setStatus(?Status $status): void
    {
        $this->status = $status;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): void
    {
        $this->comment = $comment;
    }

    public function getAudioRecordId(): ?string
    {
        return $this->audio_record_id;
    }

    public function setAudioRecordId(?string $audio_record_id): void
    {
        $this->audio_record_id = $audio_record_id;
    }

    public function getCallStartTime(): ?DateTime
    {
        return $this->call_start_time;
    }

    public function setCallStartTime(?DateTime $call_start_time): void
    {
        $this->call_start_time = $call_start_time;
    }

    public function getCallEndTime(): ?DateTime
    {
        return $this->call_end_time;
    }

    public function setCallEndTime(?DateTime $call_end_time): void
    {
        $this->call_end_time = $call_end_time;
    }

    public function getCreatedAt(): ?DateTime
    {
        return $this->created_at;
    }

    public function setCreatedAt(?DateTime $created_at): void
    {
        $this->created_at = $created_at;
    }

    public function getUpdatedAt(): ?DateTime
    {
        return $this->updated_at;
    }

    public function setUpdatedAt(?DateTime $updated_at): void
    {
        $this->updated_at = $updated_at;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): void
    {
        $this->owner = $owner;
    }
}
