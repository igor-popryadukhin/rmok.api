<?php

namespace App\Entity;

use App\Repository\OrganizationTagRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;

/**
 * @ORM\Entity(repositoryClass=OrganizationTagRepository::class)
 * @ORM\Table(name="organizations_tags")
 */
class OrganizationTag
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private int $id;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private ?string $name;

    /**
     * @var ArrayCollection|PersistentCollection
     * @ORM\ManyToOne  (targetEntity="Organization")
     */
    private $organizations;

    /**
     * @return int
     */
    public function getId(): int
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
    public function getOrganizations()
    {
        return $this->organizations;
    }

    /**
     * @param ArrayCollection|PersistentCollection $organizations
     */
    public function setOrganizations($organizations): void
    {
        $this->organizations = $organizations;
    }
}
