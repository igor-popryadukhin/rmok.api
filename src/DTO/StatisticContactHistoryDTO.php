<?php

namespace App\DTO;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class StatisticContactHistoryDTO
{
    /**
     * @param int|null    $id
     * @param int|null    $contact_id
     * @param string|null $contact_first_name
     * @param string|null $contact_last_name
     * @param string|null $contact_middle_name
     * @param int|null    $owner_id
     * @param string|null $owner_first_name
     * @param string|null $owner_last_name
     * @param string|null $owner_middle_name
     * @param int|null    $status_id
     * @param string|null $status_name
     * @param string|null $status_color
     * @param string|null $comment
     * @param string|null $audio_recording_id
     * @param string|null $call_duration
     * @param string|null $session_duration
     * @param string|null $listens_beeps
     * @param             $created_at
     */
    public function __construct(
        private ?int    $id = 0,
        private ?int    $contact_id = null,
        private ?string $contact_first_name = null,
        private ?string $contact_last_name = null,
        private ?string $contact_middle_name = null,
        private ?int    $owner_id = null,
        private ?string $owner_first_name = null,
        private ?string $owner_last_name = null,
        private ?string $owner_middle_name = null,
        private ?int    $status_id = null,
        private ?string $status_name = null,
        private ?string $status_color = null,
        private ?string $comment = null,
        private ?string $audio_recording_id = null,
        private ?string $call_duration = null,
        private ?string $session_duration = null,
        private ?string $listens_beeps = null,
        private $created_at = null
    )
    {
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return int|null
     */
    public function getContactId(): ?int
    {
        return $this->contact_id;
    }

    /**
     * @return string|null
     */
    public function getContactFirstName(): ?string
    {
        return $this->contact_first_name;
    }

    /**
     * @return string|null
     */
    public function getContactLastName(): ?string
    {
        return $this->contact_last_name;
    }

    /**
     * @return string|null
     */
    public function getContactMiddleName(): ?string
    {
        return $this->contact_middle_name;
    }

    /**
     * @return int|null
     */
    public function getOwnerId(): ?int
    {
        return $this->owner_id;
    }

    /**
     * @return string|null
     */
    public function getOwnerFirstName(): ?string
    {
        return $this->owner_first_name;
    }

    /**
     * @return string|null
     */
    public function getOwnerLastName(): ?string
    {
        return $this->owner_last_name;
    }

    /**
     * @return string|null
     */
    public function getOwnerMiddleName(): ?string
    {
        return $this->owner_middle_name;
    }

    /**
     * @return int|null
     */
    public function getStatusId(): ?int
    {
        return $this->status_id;
    }

    /**
     * @return string|null
     */
    public function getStatusName(): ?string
    {
        return $this->status_name;
    }

    /**
     * @return string|null
     */
    public function getStatusColor(): ?string
    {
        return $this->status_color;
    }

    /**
     * @return string|null
     */
    public function getComment(): ?string
    {
        return $this->comment;
    }

    /**
     * @return string|null
     */
    public function getAudioRecordingId(): ?string
    {
        return $this->audio_recording_id;
    }

    /**
     * @return string|null
     */
    public function getCallDuration(): ?string
    {
        return $this->call_duration;
    }

    /**
     * @return string|null
     */
    public function getSessionDuration(): ?string
    {
        return $this->session_duration;
    }

    /**
     * @return string|null
     */
    public function getListensBeeps(): ?string
    {
        return $this->listens_beeps;
    }

    /**
     * @return string|null
     * @throws \Exception
     */
    public function getCreatedAt()
    {
        return $this->created_at;
    }


}