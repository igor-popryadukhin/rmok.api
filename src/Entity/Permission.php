<?php

namespace Src\Entity;

use Doctrine\ORM\Mapping as ORM;
use Src\Repository\PermissionRepository;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Entity(repositoryClass=PermissionRepository::class)
 * @ORM\Table(name="permissions")
 */
class Permission
{

    /**
     * @var string|null
     * @ORM\Id
     * @ORM\Column(type="string", length=100)
     */
    private ?string $value;

    /**
     * @ORM\Id
     * @ORM\ManyToOne (targetEntity="UserRole", inversedBy="permissions", fetch="LAZY")
     */
    private ?UserRole $role;

    /**
     * Permission constructor.
     *
     * @param string|null   $name
     * @param UserRole|null $role
     */
    public function __construct(?string $name = null, ?UserRole $role = null)
    {
        $this->role = $role;
        $this->value = $name;
    }

    /**
     * @return string|null
     */
    public function getValue(): ?string
    {
        return $this->value;
    }

    /**
     * @param string|null $value
     */
    public function setValue(?string $value): void
    {
        $this->value = $value;
    }

    /**
     * @return UserRole|null
     */
    public function getRole(): ?UserRole
    {
        return $this->role;
    }

    /**
     * @param UserRole|null $role
     */
    public function setRole(?UserRole $role): void
    {
        $this->role = $role;
    }
}
