<?php

namespace App\Entity;

use App\Repository\OperatorGroupRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=OperatorGroupRepository::class)
 * @ORM\Table(name="operators_group")
 */
class OperatorGroup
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
     * @var Operator|null
     * @ORM\ManyToOne(targetEntity="Operator", fetch="EXTRA_LAZY")
     * @ORM\Column(nullable=true)
     */
    private ?Operator $team_leader;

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
     * @return Operator|null
     */
    public function getTeamLeader(): ?Operator
    {
        return $this->team_leader;
    }

    /**
     * @param Operator $team_leader
     */
    public function setTeamLeader(Operator $team_leader): void
    {
        $this->team_leader = $team_leader;
    }
}
