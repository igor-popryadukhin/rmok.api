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
     * @Assert\NotBlank
     * @ORM\Id
     * @ORM\Column(type="string", length=100)
     */
    private ?string $name;
//
//		/**
//		 * todo: На будущее, зависимость разрешений
//		 * @var string|null
//		 * @ORM\ManyToOne(targetEntity="Permission")
//		 * @ORM\JoinColumn(name="depends", referencedColumnName="name", onDelete="CASCADE", nullable=true)
//		 */
//		private ?string $depends;

    /**
     * @Assert\NotBlank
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
        $this->name = $name;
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
