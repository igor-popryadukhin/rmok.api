<?php

namespace Src\DTO;
use DateTime;

/**
 * DTO
 */
class UserDTO
{
    private int $id;
    private ?string $first_name;
    private ?string $last_name;
    private ?string $middle_name;
    private ?int $project_id;
    private ?string $project_name;
    private ?DateTime $last_activity_at;
    private ?int $group_id;
    private ?string $group_name;

    /**
     * @param int            $id
     * @param string|null    $first_name
     * @param string|null    $last_name
     * @param string|null    $middle_name
     * @param \DateTime|null $last_activity_at
     * @param int|null       $project_id
     * @param string|null    $project_name
     * @param int|null       $group_id
     * @param string|null    $group_name
     */
    public function __construct(
        int       $id,
        ?string   $first_name = null,
        ?string   $last_name = null,
        ?string   $middle_name = null,
        ?DateTime $last_activity_at = null,
        ?int      $project_id = null,
        ?string   $project_name = null,
        ?int      $group_id = null,
        ?string   $group_name = null
    )
    {
        $this->id = $id;
        $this->first_name = $first_name;
        $this->last_name = $last_name;
        $this->middle_name = $middle_name;
        $this->last_activity_at = $last_activity_at;
        $this->project_id = $project_id;
        $this->project_name = $project_name;
        $this->group_id = $group_id;
        $this->group_name = $group_name;
    }

    /**
     * @return int
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * @return string
     */
    public function getFirstName(): ?string
    {
        return $this->first_name;
    }

    /**
     * @return string
     */
    public function getLastName(): ?string
    {
        return $this->last_name;
    }

    /**
     * @return string
     */
    public function getMiddleName(): ?string
    {
        return $this->middle_name;
    }

    /**
     * @return int|null
     */
    public function getProjectId(): ?int
    {
        return $this->project_id;
    }

    /**
     * @return string|null
     */
    public function getProjectName(): ?string
    {
        return $this->project_name;
    }

    /**
     * @return DateTime|null
     */
    public function getLastActivityAt(): ?DateTime
    {
        return $this->last_activity_at;
    }

    /**
     * @return int|null
     */
    public function getGroupId(): ?int
    {
        return $this->group_id;
    }

    /**
     * @return string|null
     */
    public function getGroupName(): ?string
    {
        return $this->group_name;
    }
}