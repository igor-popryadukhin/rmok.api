<?php

namespace App\Entity;

use App\Repository\StatusRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'statuses')]
#[ORM\Entity(repositoryClass: StatusRepository::class)]
#[ORM\Cache('NONSTRICT_READ_WRITE')]
class Status implements OrganizationFilterableInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 100)]
    private ?string $name;

    #[ORM\Column(type: 'json', nullable: true)]
    private array $actions = [];

    #[ORM\ManyToOne(targetEntity: 'Project', inversedBy: 'statuses')]
    private ?Project $project;

    #[ORM\ManyToOne(targetEntity: 'StatusGroup', inversedBy: 'statuses')]
    private ?StatusGroup $group = null;

    #[ORM\ManyToOne(targetEntity: 'Organization')]
    private ?Organization $organization;

    public function __construct(
        string $name,
        StatusGroup $group
    ) {
        $this->name = $name;
        $this->group = $group;
        $this->organization = $group->getOrganization();
        $this->project = $group->getProject();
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

    public function getGroup(): ?StatusGroup
    {
        return $this->group;
    }

    /**
     * @return array
     */
    public function getActions()
    {
        return $this->actions;
    }

    public function setActions(array $actions): void
    {
        $this->actions = $actions;
    }

    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }
}
