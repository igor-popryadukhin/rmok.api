<?php

namespace App\Entity;

use App\Repository\ContactRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;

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
    private $phone_numbers;

    /**
     * @ORM\OneToOne(targetEntity="ContactPhone", fetch="EAGER")
     * @ORM\JoinColumn(referencedColumnName="value", onDelete="SET NULL")
     */
    private ?ContactPhone $phone_number_default;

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
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $field_of_activity;

    /**
     * @var ArrayCollection|PersistentCollection
     * @ORM\OneToMany(targetEntity="ContactHistory", mappedBy="contact", cascade={"remove"}, fetch="EXTRA_LAZY")
     */
    private $history;

    /**
     * @var User|null
     * @ORM\ManyToOne(targetEntity="User", fetch="EXTRA_LAZY")
     */
    private ?User $owner;

    /**
     * @var Project|null
     * @ORM\ManyToOne(targetEntity="Project", fetch="EXTRA_LAZY")
     * @ORM\Column(nullable=true)
     */
    private ?Project $project;

    /**
     * @var DateTime
     * @ORM\Column(type="datetime")
     */
    private DateTime $created_at;

    /**
     * Contact constructor.
     */
    public function __construct()
    {
        $this->phone_numbers = new ArrayCollection();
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
    public function getPhoneNumbers()
    {
        return $this->phone_numbers;
    }

    /**
     * @param ArrayCollection|PersistentCollection $phone_numbers
     */
    public function setPhoneNumbers($phone_numbers): void
    {
        $this->phone_numbers = $phone_numbers;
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
    public function getFieldOfActivity(): ?string
    {
        return $this->field_of_activity;
    }

    /**
     * @param string|null $field_of_activity
     */
    public function setFieldOfActivity(?string $field_of_activity): void
    {
        $this->field_of_activity = $field_of_activity;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getHistory()
    {
        return $this->history;
    }

    /**
     * @return ContactPhone|null
     */
    public function getPhoneNumberDefault(): ?ContactPhone
    {
        return $this->phone_number_default;
    }

    /**
     * @param ContactPhone|null $phone_number_default
     */
    public function setPhoneNumberDefault(?ContactPhone $phone_number_default): void
    {
        $this->phone_number_default = $phone_number_default;
    }

    /**
     * @return User|null
     */
    public function getOwner(): ?User
    {
        return $this->owner;
    }

    /**
     * @param User|null $owner
     */
    public function setOwner(?User $owner): void
    {
        $this->owner = $owner;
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
}
