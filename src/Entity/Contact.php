<?php

namespace Src\Entity;

use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;
use Src\Repository\ContactRepository;

/**
 * @ORM\Entity(repositoryClass=ContactRepository::class)
 * @ORM\Table(name="contacts")
 */
class Contact
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * @var ArrayCollection|PersistentCollection
     * @ORM\OneToMany(targetEntity="ContactPhone", mappedBy="contact", cascade={"ALL"}, fetch="EAGER")
     */
    private $phones;

    /**
     * @var ContactPhone|null
     * @ORM\OneToOne(targetEntity="ContactPhone", fetch="EXTRA_LAZY")
     */
    private $default_phone = null;


    /**
     * @var ArrayCollection|PersistentCollection
     * @ORM\OneToMany(targetEntity="ContactEmail", mappedBy="contact", cascade={"ALL"}, fetch="EAGER")
     */
    private $emails;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $first_name;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $last_name;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $middle_name;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $city;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $region;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $address;

    /**
     * @var string|null
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $notes;

    /**
     * @var ArrayCollection|PersistentCollection
     * @ORM\OneToMany(targetEntity="ContactHistory", mappedBy="contact", cascade={"remove"}, fetch="EXTRA_LAZY")
     */
    private $history;

    /**
     * @var User|null
     * @ORM\ManyToOne(targetEntity="User", fetch="EXTRA_LAZY")
     */
    private ?User $responsible;

    /**
     * @var Project|null
     * @ORM\ManyToOne(targetEntity="Project", fetch="EXTRA_LAZY")
     */
    private ?Project $project;

    /**
     * @var DateTime
     * @ORM\Column(type="datetime")
     */
    private DateTime $created_at;

    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization", fetch="EXTRA_LAZY")
     */
    private ?Organization $organization = null;

	/**
	 * True Означает, что мы позвонили данному контакту
	 * @ORM\Column(type="boolean")
	 */
	private ?bool $calling = false;


    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $externalId;


	/**
     * Contact constructor.
     */
    public function __construct()
    {
        $this->phones = new ArrayCollection();
        $this->emails = new ArrayCollection();
        $this->history = new ArrayCollection();
        $this->created_at = new DateTime();
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getPhones()
    {
        return $this->phones;
    }

    /**
     * @param ArrayCollection|PersistentCollection $phones
     */
    public function setPhones($phones): void
    {
        $this->phones = $phones;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getEmails()
    {
        return $this->emails;
    }

    /**
     * @param ArrayCollection|PersistentCollection $emails
     */
    public function setEmails($emails): void
    {
        $this->emails = $emails;
    }

    /**
     * @return string|null
     */
    public function getFirstName(): ?string
    {
        return $this->first_name;
    }

    /**
     * @param string|null $first_name
     */
    public function setFirstName(?string $first_name): void
    {
        $this->first_name = $first_name;
    }

    /**
     * @return string|null
     */
    public function getLastName(): ?string
    {
        return $this->last_name;
    }

    /**
     * @param string|null $last_name
     */
    public function setLastName(?string $last_name): void
    {
        $this->last_name = $last_name;
    }

    /**
     * @return string|null
     */
    public function getMiddleName(): ?string
    {
        return $this->middle_name;
    }

    /**
     * @param string|null $middle_name
     */
    public function setMiddleName(?string $middle_name): void
    {
        $this->middle_name = $middle_name;
    }

    /**
     * @return string|null
     */
    public function getCity(): ?string
    {
        return $this->city;
    }

    /**
     * @param string|null $city
     */
    public function setCity(?string $city): void
    {
        $this->city = $city;
    }

    /**
     * @return string|null
     */
    public function getRegion(): ?string
    {
        return $this->region;
    }

    /**
     * @param string|null $region
     */
    public function setRegion(?string $region): void
    {
        $this->region = $region;
    }

    /**
     * @return string|null
     */
    public function getAddress(): ?string
    {
        return $this->address;
    }

    /**
     * @param string|null $address
     */
    public function setAddress(?string $address): void
    {
        $this->address = $address;
    }

    /**
     * @return string|null
     */
    public function getNotes(): ?string
    {
        return $this->notes;
    }

    /**
     * @param string|null $notes
     */
    public function setNotes(?string $notes): void
    {
        $this->notes = $notes;
    }

    /**
     * @return string|null
     */
    public function getExternalId(): ?string
    {
        return $this->externalId;
    }

    /**
     * @param string|null $notes
     */
    public function setExternalId(?string $externalId): void
    {
        $this->externalId = $externalId;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getHistory()
    {
        return $this->history;
    }

    /**
     * @return User|null
     */
    public function getResponsible(): ?User
    {
        return $this->responsible;
    }

    /**
     * @param User|null $responsible
     */
    public function setResponsible(?User $responsible): void
    {
        $this->responsible = $responsible;
    }

    /**
     * @return Project|null
     */
    public function getProject(): ?Project
    {
        return $this->project;
    }

    /**
     * @param ?Project $project
     */
    public function setProject(?Project $project): void
    {
        $this->project = $project;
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
     * @return ContactPhone|null
     */
    public function getDefaultPhone()
    {
        return $this->default_phone;
    }

    /**
     * @param ContactPhone|null $default_phone
     */
    public function setDefaultPhone(?ContactPhone $default_phone): void
    {
        $this->default_phone = $default_phone;
    }

	/**
	 * @return DateTime
	 */
	public function getCreatedAt(): DateTime
	{
		return $this->created_at;
	}

	/**
	 * @return bool|null
	 */
	public function getCalling(): ?bool
	{
		return $this->calling;
	}

	/**
	 * @param bool|null $calling
	 */
	public function setCalling(?bool $calling): void
	{
		$this->calling = $calling;
	}
}
