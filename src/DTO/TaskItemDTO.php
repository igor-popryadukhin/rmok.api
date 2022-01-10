<?php

namespace App\DTO;

use DateTime;

/**
 * TaskItemDTO
 */
class TaskItemDTO
{
    private int $id;
    private ?string $state;
    private ?string $description;
    private ?DateTime $created_at;
    private ?DateTime $planned_for;
    private ?string $type;
    private ?int $contact_id;
    private ?string $contact_first_name;
    private ?string $contact_last_name;
    private ?string $contact_middle_name;
    private ?int $contact_status_id;
    private ?string $contact_status_name;
    private ?string $contact_status_color;
    private ?int $owner_id;
    private ?string $owner_first_name;
    private ?string $owner_last_name;
    private ?string $owner_middle_name;
    private ?int $author_id;
    private ?string $author_first_name;
    private ?string $author_last_name;
    private ?string $author_middle_name;

    public function __construct(
        int       $id,
        ?string   $state = null,
        ?string   $description = null,
        ?DateTime $created_at = null,
        ?DateTime $planned_for = null,
        ?string   $type = null,
        ?int      $contact_id = null,
        ?string   $contact_first_name = null,
        ?string   $contact_last_name = null,
        ?string   $contact_middle_name = null,
        ?int      $contact_status_id = null,
        ?string   $contact_status_name = null,
        ?string   $contact_status_color = null,
        ?int      $owner_id = null,
        ?string   $owner_first_name = null,
        ?string   $owner_last_name = null,
        ?string    $owner_middle_name = null,
        ?int       $author_id = null,
        ?string    $author_first_name = null,
        ?string    $author_last_name = null,
        ?string    $author_middle_name = null
    )
    {
        $this->id = $id;
        $this->state = $state;
        $this->description = $description;
        $this->created_at = $created_at;
        $this->planned_for = $planned_for;
        $this->type = $type;
        $this->contact_id = $contact_id;
        $this->contact_first_name = $contact_first_name;
        $this->contact_last_name = $contact_last_name;
        $this->contact_middle_name = $contact_middle_name;
        $this->contact_status_id = $contact_status_id;
        $this->contact_status_name = $contact_status_name;
        $this->contact_status_color = $contact_status_color;
        $this->owner_id = $owner_id;
        $this->owner_first_name = $owner_first_name;
        $this->owner_last_name = $owner_last_name;
        $this->owner_middle_name = $owner_middle_name;
        $this->author_id = $author_id;
        $this->author_first_name = $author_first_name;
        $this->author_last_name = $author_last_name;
        $this->author_middle_name = $author_middle_name;
    }

    /**
     * @return int
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * @return string|null
     */
    public function getState(): ?string
    {
        return $this->state;
    }

    /**
     * @return string|null
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }

    /**
     * @return \DateTime|null
     */
    public function getCreatedAt(): ?DateTime
    {
        return $this->created_at;
    }

    /**
     * @return \DateTime|null
     */
    public function getPlannedFor(): ?DateTime
    {
        return $this->planned_for;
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
     * @return string|null
     */
    public function getContactFullName(): ?string
    {
        $chunks = [];

        if (!empty($this->contact_first_name)) { $chunks[] = $this->contact_first_name; }
        if (!empty($this->contact_last_name)) { $chunks[] = $this->contact_last_name; }
        if (!empty($this->contact_middle_name)) { $chunks[] = $this->contact_middle_name; }

        return implode(" ", $chunks);
    }



    /**
     * @return int|null
     */
    public function getContactStatusId(): ?int
    {
        return $this->contact_status_id;
    }

    /**
     * @return string|null
     */
    public function getContactStatusName(): ?string
    {
        return $this->contact_status_name;
    }

    /**
     * @return string|null
     */
    public function getContactStatusColor(): ?string
    {
        return $this->contact_status_color;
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
    public function getAuthorId(): ?int
    {
        return $this->author_id;
    }

    /**
     * @return string|null
     */
    public function getAuthorFirstName(): ?string
    {
        return $this->author_first_name;
    }

    /**
     * @return string|null
     */
    public function getAuthorLastName(): ?string
    {
        return $this->author_last_name;
    }

    /**
     * @return string|null
     */
    public function getAuthorMiddleName(): ?string
    {
        return $this->author_middle_name;
    }

    /**
     * @return string|null
     */
    public function getType(): ?string
    {
        return $this->type;
    }


}