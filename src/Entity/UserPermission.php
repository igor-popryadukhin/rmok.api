<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Справочная таблица временных зон.
 *
 * @ORM\Entity
 * @ORM\Table(name="users_permissions")
 */
class UserPermission
{
    /**
     * @ORM\Id
     * @ORM\Column(type="string", length=100)
     */
    private ?string $id;

    /**
     * @var \App\Entity\User|null
     * @ORM\Id
     * @ORM\ManyToOne (targetEntity="User", inversedBy="permissions")
     */
    private ?User $user;

    /**
     * @param \App\Entity\User $user
     * @param string           $id
     */
    public function __construct(User $user, string $id)
    {
        $this->user = $user;
        $this->id = $id;
    }

    /**
     * @return string|null
     */
    public function getId(): ?string
    {
        return $this->id;
    }

    /**
     * @return \App\Entity\User|null
     */
    public function getUser(): ?User
    {
        return $this->user;
    }
}
