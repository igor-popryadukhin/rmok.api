<?php

namespace App\Entity;

use App\Repository\UserGroupRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;

#[ORM\Table(name: 'users_group')]
#[ORM\Entity(repositoryClass: UserGroupRepository::class)]
class UserGroup implements OrganizationFilterableInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\Column(type: 'string')]
    private ?string $name;

    #[ORM\ManyToOne(targetEntity: 'User', fetch: 'EXTRA_LAZY')]
    private ?User $team_leader;

    #[ORM\JoinTable(name: 'users_to_groups')]
    #[ORM\ManyToMany(targetEntity: 'User', inversedBy: 'groups', fetch: 'EXTRA_LAZY')]
    private PersistentCollection|ArrayCollection $users;

    #[ORM\ManyToOne(targetEntity: 'Organization', fetch: 'EXTRA_LAZY')]
    private ?Organization $organization;

    /**
     * UserGroup constructor.
     */
    public function __construct()
    {
        $this->users = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getTeamLeader(): ?User
    {
        return $this->team_leader;
    }

    public function setTeamLeader(?User $team_leader): void
    {
        $this->team_leader = $team_leader;
    }

    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    public function setOrganization(?Organization $organization): void
    {
        $this->organization = $organization;
    }

    public function getUsers(): ArrayCollection|PersistentCollection
    {
        return $this->users;
    }
}
