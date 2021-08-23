<?php

namespace Src\DTO;

/**
 * StatisticContactHistoryDTO
 */
class StatisticContactHistoryDTO
{
    private ?int $id;
    private ?int $contact_id;
    private ?string $contact_first_name;
    private ?string $contact_last_name;
    private ?string $contact_middle_name;
    private ?int $owner_id;
    private ?string $owner_first_name;
    private ?string $owner_last_name;
    private ?string $owner_middle_name;
    private ?int $status_id;
    private ?string $status_name;
    private ?string $status_color;
    private ?string $comment;
    private ?string $audio_recording_id;
    private ?string $speaking_duration;
    private ?string $session_duration;
    private ?string $listens_beeps;
    private ?string $created_at;

    public function __construct(
        ?int    $id = 0,
        ?int    $contact_id = null,
        ?string $contact_first_name = null,
        ?string $contact_last_name = null,
        ?string $contact_middle_name = null,
        ?int $owner_id = null,
        ?string $owner_first_name = null,
        ?string $owner_last_name = null,
        ?string $owner_middle_name = null,
        ?int    $status_id = null,
        ?string $status_name = null,
        ?string $status_color = null,
        ?string $comment = null,
        ?string $audio_recording_id = null,
        ?string $speaking_duration = null,
        ?string $session_duration = null,
        ?string $listens_beeps = null,
        ?string $created_at = null
    )
    {
        $this->id = $id;
        $this->contact_id = $contact_id;
        $this->contact_first_name = $contact_first_name;
        $this->contact_last_name = $contact_last_name;
        $this->contact_middle_name = $contact_middle_name;
        $this->owner_id = $owner_id;
        $this->owner_first_name = $owner_first_name;
        $this->owner_last_name = $owner_last_name;
        $this->owner_middle_name = $owner_middle_name;
        $this->status_id = $status_id;
        $this->status_name = $status_name;
        $this->status_color = $status_color;
        $this->comment = $comment;
        $this->audio_recording_id = $audio_recording_id;
        $this->speaking_duration = $speaking_duration;
        $this->session_duration = $session_duration;
        $this->listens_beeps = $listens_beeps;
        $this->created_at = $created_at;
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
    public function getSpeakingDuration(): ?string
    {
        return $this->speaking_duration;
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