<?php

namespace App\Entity;

use App\Repository\TaskRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=TaskRepository::class)
 * @ORM\Table(name="tasks")
 */
class Task
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private int $id;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $name;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $description;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $type;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $status;

    /**
     * Period of execution
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $period_of_execution;

    /**
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $created_at;

    /**
     * @var UserGroup|null
     * @ORM\ManyToOne(targetEntity="User", fetch="EXTRA_LAZY")
     */
    private ?UserGroup $user;

    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization", fetch="EXTRA_LAZY")
     */
    private ?Organization $organization = null;

    /**
     * Task constructor.
     */
    public function __construct()
    {
        $this->period_of_execution = new DateTime();
        $this->created_at = new DateTime();
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return UserGroup|null
     */
    public function getUser(): ?UserGroup
    {
        return $this->user;
    }

    /**
     * @param UserGroup|null $user
     */
    public function setUser(?UserGroup $user): void
    {
        $this->user = $user;
    }

    /**
     * @return DateTime|null
     */
    public function getPeriodOfExecution(): ?DateTime
    {
        return $this->period_of_execution;
    }

    /**
     * @param DateTime|null $period_of_execution
     */
    public function setPeriodOfExecution(?DateTime $period_of_execution): void
    {
        $this->period_of_execution = $period_of_execution;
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
