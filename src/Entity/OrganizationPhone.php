<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity
 * @ORM\Table(name="organizations_phones")
 */
class OrganizationPhone
{
    /**
     * @var string|null
     * @ORM\Column(name="code", type="string", length=10)
     */
    private ?string $code;

    /**
     * @var string|null
     * @ORM\Id
     * @ORM\Column(name="value", type="string", length=50)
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
     * @ORM\ManyToOne(targetEntity="Organization", cascade={"persist"}, inversedBy="phone_numbers")
     * @ORM\JoinColumn(name="contact_id", onDelete="CASCADE")
     */
    private ?Organization $organization;

    /**
     * OrganizationPhone constructor.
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
     * @return Contact|null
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
     * @return string|null
     */
    public function getCode(): ?string
    {
        return $this->code;
    }

    /**
     * @param string|null $code
     */
    public function setCode(?string $code): void
    {
        $this->code = $code;
    }
}
