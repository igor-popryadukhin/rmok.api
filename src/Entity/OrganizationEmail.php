<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity
 * @ORM\Table(name="organizations_emails")
 */
class OrganizationEmail
{
    /**
     * @var string|null
     * @ORM\Id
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
     * @ORM\Id
     * @ORM\ManyToOne(targetEntity="Organization", cascade={"persist"}, inversedBy="emails")
     * @ORM\JoinColumn(name="organization_id", onDelete="CASCADE")
     */
    private ?Organization $organization;

    /**
     * OrganizationEmail constructor.
     * @param string|null $value
     * @param string|null $label
     * @param Organization|null $organization
     */
    public function __construct(?string $value = null, ?string $label = null, ?Organization $organization = null)
    {
        $this->setValue($value);
        $this->setLabel($label);
        $this->setOrganization($organization);
    }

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
}
