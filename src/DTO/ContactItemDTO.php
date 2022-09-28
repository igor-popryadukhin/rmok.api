<?php

namespace App\DTO;

use DateTime;

/**
 * ContactItemDTO.
 */
class ContactItemDTO
{
    public function __construct(
        private $id = null,
        private $name = null,
        private $owner_id = null,
        private $owner_first_name = null,
        private $owner_last_name = null,
        private $owner_middle_name = null,
        private $project_id = null,
        private $project_name = null,
        private $status_id = null,
        private $status_name = null,
        private $status_color = null,
        private $tags = null,
        private $phones = null,
        private ?string $timezone = null,
        private ?DateTime $last_call_at = null,
        private ?DateTime $created_at = null,
        private $notes = null,
        private $region = null,
        private $city = null,
        private $address = null
    ) {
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
