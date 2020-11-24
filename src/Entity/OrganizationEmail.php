<?php

namespace Src\Entity;

use Doctrine\ORM\Mapping as ORM;
use Src\Repository\OrganizationEmailRepository;

/**
 * @ORM\Entity(repositoryClass=OrganizationEmailRepository::class)
 * @ORM\Table(name="organizations_emails")
 */
class OrganizationEmail
{
    /**
     * @var int|null
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * @var string|null
     * @ORM\Column(type="string", length=255)
     */
    private ?string $value;

    /**
     * @var string|null
     * @ORM\Column(type="string", length=255)
     */
    private ?string $label;

    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization", cascade={"persist"}, inversedBy="emails")
     * @ORM\JoinColumn(name="organization_id", onDelete="CASCADE")
     */
    private ?Organization $organization;

    /**
     * @return string|null
     */
    public function getValue(): ?string
    {
        return $this->value;
    }

    /**
     * @param string|null $value
     */
    public function setValue(?string $value): void
    {
        $this->value = $value;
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
     * @return string|null
     */
    public function getLabel(): ?string
    {
        return $this->label;
    }

    /**
     * @param string|null $label
     */
    public function setLabel(?string $label): void
    {
        $this->label = $label;
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }
}
