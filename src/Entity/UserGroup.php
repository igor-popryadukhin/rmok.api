<?php

namespace Src\Entity;

use Doctrine\ORM\Mapping as ORM;
use Src\Repository\UserGroupRepository;

/**
 * @ORM\Entity(repositoryClass=UserGroupRepository::class)
 * @ORM\Table(name="users_group")
 */
class UserGroup implements OrganizationFilterableInterface
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private int $id;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $name;

    /**
     * @var User|null
     * @ORM\ManyToOne (targetEntity="User", fetch="EXTRA_LAZY")
     * @ORM\JoinColumn(name="team_leader_id", referencedColumnName="id", onDelete="SET NULL")
     */
    private ?User $team_leader;


    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization", fetch="EXTRA_LAZY")
     */
    private ?Organization $organization;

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
     * @return User|null
     */
    public function getTeamLeader(): ?User
    {
        return $this->team_leader;
    }

    /**
     * @param User|null $team_leader
     */
    public function setTeamLeader(?User $team_leader): void
    {
        $this->team_leader = $team_leader;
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
}
