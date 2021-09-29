<?php

namespace Src\Entity;

use Doctrine\ORM\Mapping as ORM;
use Src\Repository\ContactPhoneRepository;

/**
 * @ORM\Entity(repositoryClass=ContactPhoneRepository::class)
 * @ORM\Table(name="contacts_phones", indexes={@ORM\Index(name="CONTACT_PHONES_INDEX", columns={"raw"})})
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
     * @ORM\Column(type="string", length=20)
     */
    private ?string $raw;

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
     */
    private ?Contact $contact;

    public function __construct(Contact $contact)
    {
        $this->contact = $contact;
    }

    /**
     * @return string|null
     */
    public function getRaw(): ?string
    {
        return $this->raw;
    }

    /**
     * @param string|null $raw
     */
    public function setRaw(?string $raw): void
    {
        $this->raw = $raw;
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
