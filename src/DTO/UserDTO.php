<?php

namespace App\DTO;

use DateTime;

/**
 * DTO.
 */
class UserDTO
{
    public function __construct(
        private int $id,
        private ?string $first_name = null,
        private ?string $last_name = null,
        private ?string $middle_name = null,
        private ?string $login = null,
        private ?DateTime $last_activity_at = null,
        private ?int $project_id = null,
        private ?string $project_name = null,
        private ?int $group_id = null,
        private ?string $group_name = null,
        private ?string $dialer_state = null,
        private bool $online = false
    ) {
    }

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

    public function getProjectId(): ?int
    {
        return $this->project_id;
    }

    public function getProjectName(): ?string
    {
        return $this->project_name;
    }

    public function getLastActivityAt(): ?DateTime
    {
        return $this->last_activity_at;
    }

    public function getGroupId(): ?int
    {
        return $this->group_id;
    }

    public function getGroupName(): ?string
    {
        return $this->group_name;
    }

    public function getDialerState(): ?string
    {
        return $this->dialer_state;
    }

    public function isOnline(): bool
    {
        return $this->online;
    }

    public function getLogin(): ?string
    {
        return $this->login;
    }
}
