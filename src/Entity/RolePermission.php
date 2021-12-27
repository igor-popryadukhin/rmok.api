<?php

namespace App\Entity;

use App\Repository\RolePermissionRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=RolePermissionRepository::class)
 * @ORM\Table(name="roles_permissions")
 */
class RolePermission
{
    /**
     * @ORM\Id
     * @ORM\Column(type="string", length=100)
     */
    private ?string $id;

    /**
     * @ORM\Id
     * @ORM\ManyToOne (targetEntity="Role", inversedBy="permissions")
     */
    private ?Role $role;

    /**
     * UserRole constructor.
     */
    public function __construct(Role $role, string $id)
    {
        $this->role = $role;
        $this->id = $id;
    }

    /**
     * @return int|null
     */
    public function getId(): ?string
    {
        return $this->id;
    }

    /**
     * @return \App\Entity\Role|null
     */
    public function getRole()
    {
        return $this->role;
    }
}
