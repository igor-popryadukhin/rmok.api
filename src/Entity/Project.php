<?php

namespace App\Entity;

use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;
use App\Repository\ProjectRepository;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Entity(repositoryClass=ProjectRepository::class)
 * @ORM\Table(name="projects")
 * @ORM\Cache("NONSTRICT_READ_WRITE")
 */
class Project implements ProjectInterface, OrganizationFilterableInterface
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $name;

    /**
     * @var string|null
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $description;

    /**
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $created_at;

    /**
     * Участники проекта
     *
     * @var ArrayCollection|PersistentCollection
     * @ORM\ManyToMany(targetEntity="User", inversedBy="projects", fetch="EXTRA_LAZY")
     * @ORM\JoinTable(name="projects_to_users")
     */
    private $members;

    /**
     * Пользователи находящиеся непосредственно в проекте
     *
     * @var ArrayCollection|PersistentCollection
     * @ORM\OneToMany (targetEntity="User", mappedBy="project", fetch="EXTRA_LAZY")
     */
    private $users;

    /**
     * @var Organization|null
     * @Assert\NotBlank()
     * @ORM\ManyToOne(targetEntity="Organization", inversedBy="projects", fetch="LAZY")
     */
    private ?Organization $organization;

    /**
     * Статусы проекта
     *
     * @var ArrayCollection|PersistentCollection
     * @ORM\OneToMany (targetEntity="StatusGroup", mappedBy="project", cascade={"ALL"}, fetch="EXTRA_LAZY")
     */
    private $statuses;

    /**
     * @var string|null
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $scenario;

    /**
     * @var boolean
     * @ORM\Column(type="boolean", nullable=true, options={"default": 0})
     */
    private bool $deleted = false;

    /**
     * Номер очереди.
     * Должен быть уникальным.
     * @var string|null
     * @ORM\Column(type="string", nullable=true, length=50, unique=true)
     */
    private ?string $queue_number = null;

    /**
     * Project constructor.
     */
    public function __construct(
        string $name,
        Organization $organization
    )
    {
        $this->name = $name;
        $this->organization = $organization;

        $this->statuses = new ArrayCollection();
        $this->members = new ArrayCollection();
        $this->users = new ArrayCollection();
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
     * @return DateTime|null
     */
    public function getCreatedAt(): ?DateTime
    {
        return $this->created_at;
    }

    /**
     * @param DateTime|null $created_at
     */
    public function setCreatedAt(?DateTime $created_at): void
    {
        $this->created_at = $created_at;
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
    public function setName(string $name): void
    {
        $this->name = $name;
    }

    /**
     * @return string|null
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }

    /**
     * @param string|null $description
     */
    public function setDescription(?string $description): void
    {
        $this->description = $description;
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
    public function getMembers()
    {
        return $this->members;
    }

    /**
     * @param ArrayCollection|PersistentCollection $members
     */
    public function setMembers($members): void
    {
        $this->members = $members;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getStatuses()
    {
        return $this->statuses;
    }

    /**
     * @param ArrayCollection|PersistentCollection $statuses
     */
    public function setStatuses($statuses): void
    {
        $this->statuses = $statuses;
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
    public function getScenario(): ?string
    {
        return $this->scenario;
    }

    /**
     * @param string|null $scenario
     */
    public function setScenario(?string $scenario): void
    {
        $this->scenario = $scenario;
    }

    /**
     * @return bool
     */
    public function isDeleted()
    {
        return $this->deleted;
    }

    /**
     * @param bool $deleted
     */
    public function setDeleted(bool $deleted): void
    {
        $this->deleted = $deleted;
    }

    /**
     * @return string|null
     */
    public function getQueueNumber(): ?string
    {
        return $this->queue_number;
    }

    /**
     * @param string|null $queue_number
     */
    public function setQueueNumber(?string $queue_number): void
    {
        $this->queue_number = $queue_number;
    }
}
