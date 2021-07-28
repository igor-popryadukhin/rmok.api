<?php

namespace Src\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;
use Src\Repository\UserRoleRepository;

/**
 * @ORM\Entity(repositoryClass=UserRoleRepository::class)
 * @ORM\Table(name="users_roles")
 */
class UserRole implements OrganizationFilterableInterface
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $name;

    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization", inversedBy="roles", fetch="LAZY")
     */
    private ?Organization $organization;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $value = null;

    /**
     * @var ArrayCollection|PersistentCollection
     * @ORM\OneToMany(targetEntity="User", mappedBy="role", cascade={"ALL"}, fetch="EXTRA_LAZY")
     */
    private $users;

    /**
     * @var ArrayCollection|PersistentCollection
     * @ORM\OneToMany (targetEntity="Permission", mappedBy="role", cascade={"ALL"})
     */
    private $permissions;

    /**
     * UserRole constructor.
     */
    public function __construct()
    {
        $this->users = new ArrayCollection();
        $this->value = new ArrayCollection();
        $this->permissions = new ArrayCollection();
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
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
     * @return ArrayCollection
     */
    public function getValue()
    {
        return $this->value;
    }

    /**
     * @param ArrayCollection $value
     */
    public function setValue($value): void
    {
        $this->value = $value;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getUsers()
    {
        return $this->users;
    }

    /**
     * @param ArrayCollection|PersistentCollection $users
     */
    public function setUsers($users): void
    {
        $this->users = $users;
    }

    /**
     * @return string|null
     */
    public function getUse(): ?string
    {
        return $this->use;
    }

    /**
     * @param string|null $use
     */
    public function setUse(?string $use): void
    {
        $this->use = $use;
    }

    /**
     * @return Organization|null
     */
    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    /**
     * @param Organization|null $organization
     */
    public function setOrganization(?Organization $organization): void
    {
        $this->organization = $organization;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getPermissions()
    {
        return $this->permissions;
    }

    /**
     * @param ArrayCollection|PersistentCollection $permissions
     */
    public function setPermissions(ArrayCollection $permissions): void
    {
        $this->permissions = $permissions;
    }

}
