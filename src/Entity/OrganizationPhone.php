<?php

namespace App\Entity;

use App\Repository\OrganizationPhoneRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=OrganizationPhoneRepository::class)
 * @ORM\Table(name="organizations_phones")
 */
class OrganizationPhone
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
     * @ORM\Column(type="string", length=3)
     */
    private ?string $country_calling_code;


    /**
     * @var string|null
     * @ORM\Column(type="string", length=2)
     */
    private ?string $country_code;

    /**
     * @var string|null
     * @ORM\Column(name="value", type="string", length=20)
     */
    private ?string $value;

	/**
	 * @var string|null
	 * @ORM\Column(type="string", length=50)
	 */
	private ?string $international;

    /**
     * @var string|null
     * @ORM\Column(type="string", length=100)
     */
    private ?string $label;

    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization", cascade={"persist"}, inversedBy="phone_numbers")
     * @ORM\JoinColumn(name="contact_id", onDelete="CASCADE")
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
    public function getCountryCallingCode(): ?string
    {
        return $this->country_calling_code;
    }

    /**
     * @param string|null $country_calling_code
     */
    public function setCountryCallingCode(?string $country_calling_code): void
    {
        $this->country_calling_code = $country_calling_code;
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
    public function getCountryCode(): ?string
    {
        return $this->country_code;
    }

    /**
     * @param string|null $country_code
     */
    public function setCountryCode(?string $country_code): void
    {
        $this->country_code = $country_code;
    }

	/**
	 * @return string|null
	 */
	public function getInternational(): ?string
	{
		return $this->international;
	}

	/**
	 * @param string|null $international
	 */
	public function setInternational(?string $international): void
	{
		$this->international = $international;
	}
}
