<?php

namespace App\Entity;

use App\DBAL\RoleType;
use App\Repository\UserRoleRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=UserRoleRepository::class)
 * @ORM\Table(name="users_roles")
 */
class UserRole
{
    /**
     * @ORM\Id
     * @ORM\Column(type="role")
     */
    private string $id;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $name;

    /**
     * @var array|null
     * @ORM\Column(type="array")
     */
    private ?array $attributes = [];

    /**
     * @return string|null
     */
    public function getId(): ?string
    {
        return $this->id;
    }

    /**
     * @return string|null
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * @param string|null $name
     */
    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    /**
     * @return array|null
     */
    public function getAttributes(): ?array
    {
        return $this->attributes;
    }

    /**
     * @param array|null $attributes
     */
    public function setAttributes(?array $attributes): void
    {
        $this->attributes = $attributes;
    }

    /**
     * @param string $id
     */
    public function setId(string $id): void
    {
        $this->id = $id;
    }

    /**
     * This is an assistant for determining belonging to certain minorities.
     *
     * Will return true if this is the operator
     * @return bool
     */
    public function isLeaderOperator(): bool
    {
        return $this->id == RoleType::R_OPERATOR;
    }

    /**
     * This is an assistant for determining belonging to certain minorities.
     *
     * Will return true if this is the head of the group
     * @return bool
     */
    public function isLeaderGroup(): bool
    {
        return $this->id == RoleType::R_LEADER_GROUP;
    }

    /**
     * This is an assistant for determining belonging to certain minorities.
     *
     * Will return true if this is the head of the call center
     * @return bool
     */
    public function isLeaderCC(): bool
    {
        return $this->id == RoleType::R_LEADER_CC;
    }

    /**
     * This is an assistant for determining belonging to certain minorities.
     *
     * Will return true if this is the administrator
     * @return bool
     */
    public function isAdmin(): bool
    {
        return $this->id == RoleType::R_ADMIN;
    }

}
