<?php

namespace App\DTO;

use DateTime;
use DateTimeZone;

/**
 * ContactItemQueueDTO
 */
class ContactItemQueueDTO
{
    private $id;
    private $name;
    private $status_id;
    private $status_name;
    private $status_color;
    private ?DateTime $last_call_at;
    private $timezone;
    private ?DateTime $created_at;
    private $region;
    private $city;
    private $address;
    private $weight;
    private $color;
    private $icon;

    public function __construct(
        ?int          $id = null,
                      $name = null,
        ?int          $status_id = null,
                      $status_name = null,
                      $status_color = null,
        ?DateTimeZone $timezone = null,
        ?DateTime     $last_call_at = null,
        ?DateTime     $created_at = null,
                      $region = null,
                      $city = null,
                      $address = null,
                      $weight = null,
                      $color = null,
                      $icon = null
    )
    {
        $this->id = $id;
        $this->name = $name;
        $this->status_id = $status_id;
        $this->status_name = $status_name;
        $this->status_color = $status_color;
        $this->last_call_at = $last_call_at;
        $this->timezone = $timezone;
        $this->created_at = $created_at;
        $this->region = $region;
        $this->city = $city;
        $this->address = $address;
        $this->weight = $weight;
        $this->color = $color;
        $this->icon = $icon;
    }

    /**
     * @return int
     */
    public function getId()
    {
        return (int)$this->id;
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
    public function getStatusId()
    {
        return (int)$this->status_id;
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
     * @return \DateTime|null
     */
    public function getLastCallAt(): ?DateTime
    {
        return $this->last_call_at;
    }

    /**
     * @return \DateTimeZone|null
     */
    public function getTimezone(): ?DateTimeZone
    {
        return $this->timezone ?? new DateTimeZone(date_default_timezone_get());
    }

    /**
     * @return \DateTime|null
     */
    public function getCreatedAt(): ?DateTime
    {
        return $this->created_at;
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

    /**
     * @return mixed|null
     */
    public function getWeight()
    {
        return $this->weight;
    }

    /**
     * @return mixed|null
     */
    public function getColor()
    {
        return $this->color;
    }

    /**
     * @return mixed|null
     */
    public function getIcon()
    {
        return $this->icon;
    }
}