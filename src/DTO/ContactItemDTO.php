<?php

namespace Src\DTO;

use DateTime;

/**
 * ContactItemDTO
 */
class ContactItemDTO
{
    private $id;
    private $first_name;
    private $last_name;
    private $middle_name;
    private $owner_id;
    private $owner_first_name;
    private $owner_last_name;
    private $owner_middle_name;
    private $project_id;
    private $project_name;
    private $last_status_id;
    private $last_status_name;
    private $last_status_color;
    private ?DateTime $last_call_at;
    private $timezone;
    private ?DateTime $created_at;

    public function __construct(
        $id = null,
        $first_name = null,
        $last_name = null,
        $middle_name = null,
        $owner_id = null,
        $owner_first_name = null,
        $owner_last_name = null,
        $owner_middle_name = null,
        $project_id = null,
        $project_name = null,
        $last_status_id = null,
        $last_status_name = null,
        $last_status_color = null,
        $last_call_at = null,
        $timezone = null,
        ?DateTime $created_at = null
    )
    {
        $this->id = $id;
        $this->first_name = $first_name;
        $this->last_name = $last_name;
        $this->middle_name = $middle_name;
        $this->owner_id = $owner_id;
        $this->owner_first_name = $owner_first_name;
        $this->owner_last_name = $owner_last_name;
        $this->owner_middle_name = $owner_middle_name;
        $this->project_id = $project_id;
        $this->project_name = $project_name;
        $this->last_status_id = $last_status_id;
        $this->last_status_name = $last_status_name;
        $this->last_status_color = $last_status_color;
        $this->last_call_at = $last_call_at;
        $this->timezone = $timezone;
        $this->created_at = $created_at;
    }

    /**
     * @return int
     */
    public function getId(): int
    {
        return (int)$this->id;
    }

    /**
     * @return mixed|null
     */
    public function getFirstName()
    {
        return $this->first_name;
    }

    /**
     * @return mixed|null
     */
    public function getLastName()
    {
        return $this->last_name;
    }

    /**
     * @return mixed|null
     */
    public function getMiddleName()
    {
        return $this->middle_name;
    }

    /**
     * @return mixed|null
     */
    public function getOwnerId()
    {
        return $this->owner_id;
    }

    /**
     * @return mixed|null
     */
    public function getOwnerFirstName()
    {
        return $this->owner_first_name;
    }

    /**
     * @return mixed|null
     */
    public function getOwnerLastName()
    {
        return $this->owner_last_name;
    }

    /**
     * @return mixed|null
     */
    public function getOwnerMiddleName()
    {
        return $this->owner_middle_name;
    }

    /**
     * @return mixed|null
     */
    public function getProjectId()
    {
        return $this->project_id;
    }

    /**
     * @return mixed|null
     */
    public function getProjectName()
    {
        return $this->project_name;
    }

    /**
     * @return mixed|null
     */
    public function getLastStatusId()
    {
        return $this->last_status_id;
    }

    /**
     * @return mixed|null
     */
    public function getLastStatusName()
    {
        return $this->last_status_name;
    }

    /**
     * @return mixed|null
     */
    public function getLastStatusColor()
    {
        return $this->last_status_color;
    }

    /**
     * @return \DateTime|mixed|null
     */
    public function getLastCallAt()
    {
        return $this->last_call_at;
    }

    /**
     * @return mixed|null
     */
    public function getTimezone()
    {
        return $this->timezone;
    }

    /**
     * @return \DateTime|null
     */
    public function getCreatedAt(): ?DateTime
    {
        return $this->created_at;
    }


}