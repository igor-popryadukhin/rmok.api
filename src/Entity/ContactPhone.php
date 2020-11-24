<?php

namespace App\Entity;

use App\Repository\ContactPhoneRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=ContactPhoneRepository::class)
 * @ORM\Table(name="contacts_phones", indexes={@ORM\Index(name="CONTACT_PHONES_INDEX", columns={"value"})})
 */
class ContactPhone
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
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $label;

    /**
     * @var Contact|null
     * @ORM\ManyToOne(targetEntity="Contact", cascade={"persist"}, inversedBy="phones")
     * @ORM\JoinColumn(name="contact_id", onDelete="CASCADE")
     */
    private ?Contact $contact;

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
    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    /**
     * @param Contact|null $contact
     */
    public function setContact(?Contact $contact): void
    {
        $this->contact = $contact;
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
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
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
