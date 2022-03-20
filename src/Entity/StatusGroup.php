<?php

namespace App\Entity;

use App\Repository\StatusGroupRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;

/**
 * @ORM\Entity(repositoryClass=StatusGroupRepository::class)
 * @ORM\Table(name="statuses_groups")
 * @ORM\Cache("NONSTRICT_READ_WRITE")
 */
class StatusGroup implements OrganizationFilterableInterface
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id;

    /**
     * @ORM\Column(type="string", length=50)
     */
    private ?string $name;

    /**
     * @ORM\Column(type="string", nullable=true, length=9)
     */
    private ?string $color;

    /**
     * @var ArrayCollection|PersistentCollection
     * @ORM\OneToMany(targetEntity="Status", cascade={"ALL"}, mappedBy="group", fetch="EXTRA_LAZY")
     */
    private $statuses;

    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization", fetch="LAZY")
     */
    private ?Organization $organization;

    /**
     * @var Project|null
     * @ORM\ManyToOne(targetEntity="Project", inversedBy="statuses", fetch="LAZY")
     * @ORM\JoinColumn(name="project_id", referencedColumnName="id", onDelete="SET NULL")
     */
    private ?Project $project;

    /**
     * StatusGroup constructor.
     */
    public function __construct()
    {
        $this->statuses = new ArrayCollection();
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
     * @return string|null
     */
    public function getColor(): ?string
    {
        return $this->color;
    }

    /**
     * @param string|null $color
     */
    public function setColor(?string $color): void
    {
        $this->color = $color;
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
     * @return ArrayCollection
     */
    public function getStatuses()
    {
        return $this->statuses;
    }

    /**
     * @param ArrayCollection $statuses
     */
    public function setStatuses(ArrayCollection $statuses): void
    {
        $this->statuses = $statuses;
    }

    /**
     * @return Project|null
     */
    public function getProject(): ?Project
    {
        return $this->project;
    }

    /**
     * @param Project|null $project
     */
    public function setProject(?Project $project): void
    {
        $this->project = $project;
    }
}
