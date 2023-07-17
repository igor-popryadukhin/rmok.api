<?php

namespace App\Entity;

use App\Repository\StatusGroupRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;

#[ORM\Table(name: 'statuses_groups')]
#[ORM\Entity(repositoryClass: StatusGroupRepository::class)]
#[ORM\Cache('NONSTRICT_READ_WRITE')]
class StatusGroup implements OrganizationFilterableInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 50)]
    private ?string $name;

    #[ORM\Column(type: 'string', nullable: true, length: 50)]
    private ?string $color;

    /**
     * @var ArrayCollection|PersistentCollection
     */
    #[ORM\OneToMany(targetEntity: Status::class, cascade: ['ALL'], mappedBy: 'group', fetch: 'EXTRA_LAZY')]
    private $statuses;

    #[ORM\ManyToOne(targetEntity: 'Organization', fetch: 'LAZY')]
    private ?Organization $organization;

    #[ORM\ManyToOne(targetEntity: 'Project', inversedBy: 'statuses', fetch: 'LAZY')]
    #[ORM\JoinColumn(name: 'project_id', referencedColumnName: 'id', onDelete: 'SET NULL')]
    private ?Project $project;

    /**
     * StatusGroup constructor.
     */
    public function __construct(
        string $name,
        string $color,
        Project $project
    ) {
        $this->name = $name;
        $this->color = $color;
        $this->project = $project;
        $this->organization = $project->getOrganization();
        $this->statuses = new ArrayCollection();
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

    public function getColor(): ?string
    {
        return $this->color;
    }

    public function setColor(?string $color): void
    {
        $this->color = $color;
    }

    /**
     * @return ArrayCollection
     */
    public function getStatuses()
    {
        return $this->statuses;
    }

    public function setStatuses(ArrayCollection $statuses): void
    {
        $this->statuses = $statuses;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }
}
