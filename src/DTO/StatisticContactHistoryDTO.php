<?php

namespace App\DTO;

use Exception;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class StatisticContactHistoryDTO
{
    /**
     * @param $created_at
     */
    public function __construct(
        private ?int $id = 0,
        private ?int $contact_id = null,
        private ?string $contact_first_name = null,
        private ?string $contact_last_name = null,
        private ?string $contact_middle_name = null,
        private ?int $owner_id = null,
        private ?string $owner_first_name = null,
        private ?string $owner_last_name = null,
        private ?string $owner_middle_name = null,
        private ?int $status_id = null,
        private ?string $status_name = null,
        private ?string $status_color = null,
        private ?string $comment = null,
        private ?string $audio_recording_id = null,
        private ?string $call_duration = null,
        private ?string $listens_beeps = null,
        private $created_at = null
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getContactId(): ?int
    {
        return $this->contact_id;
    }

    public function getContactFirstName(): ?string
    {
        return $this->contact_first_name;
    }

    public function getContactLastName(): ?string
    {
        return $this->contact_last_name;
    }

    public function getContactMiddleName(): ?string
    {
        return $this->contact_middle_name;
    }

    public function getOwnerId(): ?int
    {
        return $this->owner_id;
    }

    public function getOwnerFirstName(): ?string
    {
        return $this->owner_first_name;
    }

    public function getOwnerLastName(): ?string
    {
        return $this->owner_last_name;
    }

    public function getOwnerMiddleName(): ?string
    {
        return $this->owner_middle_name;
    }

    public function getStatusId(): ?int
    {
        return $this->status_id;
    }

    public function getStatusName(): ?string
    {
        return $this->status_name;
    }

    public function getStatusColor(): ?string
    {
        return $this->status_color;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function getAudioRecordingId(): ?string
    {
        return $this->audio_recording_id;
    }

    public function getCallDuration(): ?string
    {
        return $this->call_duration;
    }

    public function getListensBeeps(): ?string
    {
        return $this->listens_beeps;
    }

    /**
     * @return string|null
     *
     * @throws Exception
     */
    public function getCreatedAt()
    {
        return $this->created_at;
    }
}
