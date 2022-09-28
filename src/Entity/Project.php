<?php

namespace App\Entity;

use App\Repository\ProjectRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Table(name: 'projects')]
#[ORM\Entity(repositoryClass: ProjectRepository::class)]
class Project implements ProjectInterface, OrganizationFilterableInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\Column(type: 'uuid')]
    private ?UuidInterface $uuid = null;

    #[ORM\Column(type: 'string')]
    private ?string $name;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description;

    #[ORM\Column(type: 'datetime')]
    private ?DateTime $created_at;

    /**
     * Участники проекта.
     */
    #[ORM\ManyToMany(targetEntity: 'User', mappedBy: 'projects', fetch: 'EXTRA_LAZY')]
    private PersistentCollection|ArrayCollection $members;

    #[Assert\NotBlank]
    #[ORM\ManyToOne(targetEntity: 'Organization', fetch: 'LAZY', inversedBy: 'projects')]
    private ?Organization $organization;

    /**
     * Статусы проекта.
     *
     * @var ArrayCollection|PersistentCollection
     */
    #[ORM\OneToMany(mappedBy: 'project', targetEntity: StatusGroup::class, cascade: ['ALL'], fetch: 'EXTRA_LAZY')]
    private PersistentCollection|ArrayCollection $statuses;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $scenario = null;

    #[ORM\Column(type: 'boolean', nullable: true, options: ['default' => 0])]
    private bool $deleted = false;

    /**
     * Номер очереди.
     * Должен быть уникальным.
     */
    #[ORM\Column(type: 'string', nullable: true, length: 50, unique: true)]
    private ?string $queue_number = null;

    /**
     * Project constructor.
     */
    public function __construct(
        string $name,
        Organization $organization
    ) {
        $this->name = $name;
        $this->organization = $organization;

        $this->statuses = new ArrayCollection();
        $this->members = new ArrayCollection();
        $this->created_at = new DateTime();

        $this->uuid = Uuid::uuid4();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreatedAt(): DateTime
    {
        return $this->created_at;
    }

    public function setCreatedAt(?DateTime $created_at): void
    {
        $this->created_at = $created_at;
    }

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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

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

    public function getScenario(): ?string
    {
        return $this->scenario;
    }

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

    public function setDeleted(bool $deleted): void
    {
        $this->deleted = $deleted;
    }

    public function getQueueNumber(): ?string
    {
        return $this->queue_number;
    }

    public function setQueueNumber(?string $queue_number): void
    {
        $this->queue_number = $queue_number;
    }

    public function getUuid(): ?UuidInterface
    {
        return $this->uuid;
    }
}
