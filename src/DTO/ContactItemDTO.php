<?php

namespace App\DTO;

use DateTime;
use DateTimeZone;

/**
 * ContactItemDTO
 */
class ContactItemDTO
{
    private $id;
    private $name;
    private $owner_id;
    private $owner_first_name;
    private $owner_last_name;
    private $owner_middle_name;
    private $project_id;
    private $project_name;
    private $status_id;
    private $status_name;
    private $status_color;
    private $last_call_at;
    private $timezone;
    private $tags;
    private $phones;
    private ?DateTime $created_at;
    private $notes;
    private $region;
    private $city;
    private $address;

    public function __construct(
        $id = null,
        $name = null,
        $owner_id = null,
        $owner_first_name = null,
        $owner_last_name = null,
        $owner_middle_name = null,
        $project_id = null,
        $project_name = null,
        $status_id = null,
        $status_name = null,
        $status_color = null,
        $tags = null,
        $phones = null,
        ?DateTimeZone $timezone = null,
        ?DateTime $last_call_at = null,
        ?DateTime $created_at = null,
        $notes = null,
        $region = null,
        $city = null,
        $address = null
    )
    {
        $this->id = $id;
        $this->name = $name;
        $this->owner_id = $owner_id;
        $this->owner_first_name = $owner_first_name;
        $this->owner_last_name = $owner_last_name;
        $this->owner_middle_name = $owner_middle_name;
        $this->project_id = $project_id;
        $this->project_name = $project_name;
        $this->status_id = $status_id;
        $this->status_name = $status_name;
        $this->status_color = $status_color;
        $this->tags = $tags;
        $this->phones = $phones;
        $this->last_call_at = $last_call_at;
        $this->timezone = $timezone;
        $this->created_at = $created_at;
        $this->notes = $notes;
        $this->region = $region;
        $this->city = $city;
        $this->address = $address;
    }

    /**
     * @return mixed|null
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * @return mixed|null
     */
    public function getName()
    {
        return $this->name;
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
    public function getStatusId()
    {
        return $this->status_id;
    }

    /**
     * @return mixed|null
     */
    public function getStatusName()
    {
        return $this->status_name;
    }

    /**
     * @return mixed|null
     */
    public function getStatusColor()
    {
        return $this->status_color;
    }

    /**
     * @return mixed|null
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
     * @return mixed|null
     */
    public function getTags()
    {
        return $this->tags;
    }

    /**
     * @return mixed|null
     */
    public function getPhones()
    {
        return $this->phones;
    }

    /**
     * @return mixed|null
     */
    public function getCreatedAt()
    {
        return $this->created_at;
    }

    /**
     * @return mixed|null
     */
    public function getNotes()
    {
        return $this->notes;
    }

    /**
     * @return mixed|null
     */
    public function getRegion()
    {
        return $this->region;
    }

    /**
     * @return mixed|null
     */
    public function getCity()
    {
        return $this->city;
    }

    /**
     * @return mixed|null
     */
    public function getAddress()
    {
        return $this->address;
    }
}