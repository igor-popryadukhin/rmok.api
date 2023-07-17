<?php

namespace App\Entity;

use App\Repository\OrganizationRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Table(name: 'organizations')]
#[ORM\Entity(repositoryClass: OrganizationRepository::class)]
#[UniqueEntity(fields: ['email'], errorPath: 'email', message: '"Thecompanywiththespecifiedemailaddressalready')]
#[UniqueEntity(fields: ['phone'], errorPath: 'phone', message: '"Thecompanywiththespecifiedphonenumberalready')]
class Organization
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\Column(type: 'uuid', unique: true)]
    private ?UuidInterface $uuid;

    #[ORM\Column(type: 'string', length: 255)]
    private ?string $name;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $site;

    /**
     * Сфера деятельности.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $sphere_activity;

    /**
     * ИНН.
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $inn;

    /**
     * КПП
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $cpp;

    /**
     * @var ArrayCollection|PersistentCollection
     */
    #[ORM\OneToMany(targetEntity: 'Project', mappedBy: 'organization', fetch: 'EXTRA_LAZY')]
    private $projects;

    #[ORM\Column(type: 'string', unique: true, nullable: true)]
    private ?string $phone;

    #[ORM\Column(type: 'string', unique: true, nullable: true)]
    private ?string $email;

    /**
     * Ответственный.
     */
    #[ORM\ManyToOne(targetEntity: 'User', fetch: 'EXTRA_LAZY')]
    private ?User $responsible;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $city;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $address;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $region;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description;

    /**
     * Для удаления.
     */
    #[ORM\Column(type: 'boolean', nullable: true, options: ['default' => 0])]
    private ?bool $to_remove = false;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $webHookFirst = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $created_at;

    /**
     * Organization constructor.
     */
    public function __construct(string $name)
    {
        $this->name = $name;
        $this->projects = new ArrayCollection();
        $this->created_at = new DateTime();
        $this->uuid = Uuid::uuid4();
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

    public function getWebHookFirst(): ?string
    {
        return $this->webHookFirst;
    }

    public function setWebHookFirst(?string $webHookFirst): void
    {
        $this->webHookFirst = $webHookFirst;
    }

    public function getSphereActivity(): ?string
    {
        return $this->sphere_activity;
    }

    public function setSphereActivity(?string $sphere_activity): void
    {
        $this->sphere_activity = $sphere_activity;
    }

    public function getInn(): ?string
    {
        return $this->inn;
    }

    public function setInn(?string $inn): void
    {
        $this->inn = $inn;
    }

    public function getCpp(): ?string
    {
        return $this->cpp;
    }

    public function setCpp(?string $cpp): void
    {
        $this->cpp = $cpp;
    }

    public function getSite(): ?string
    {
        return $this->site;
    }

    public function setSite(?string $site): void
    {
        $this->site = $site;
    }

    public function getResponsible(): ?User
    {
        return $this->responsible;
    }

    public function setResponsible(?User $responsible): void
    {
        $this->responsible = $responsible;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): void
    {
        $this->email = $email;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    /**
     * @param ArrayCollection|PersistentCollection $phone
     */
    public function setPhone($phone): void
    {
        $this->phone = $phone;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): void
    {
        $this->city = $city;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): void
    {
        $this->address = $address;
    }

    public function getRegion(): ?string
    {
        return $this->region;
    }

    public function setRegion(?string $region): void
    {
        $this->region = $region;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getToRemove(): ?bool
    {
        return $this->to_remove;
    }

    public function setToRemove(?bool $to_remove): void
    {
        $this->to_remove = $to_remove;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getProjects()
    {
        return $this->projects;
    }

    /**
     * @param ArrayCollection|PersistentCollection $projects
     */
    public function setProjects($projects): void
    {
        $this->projects = $projects;
    }

    /**
     * @return DateTime|int
     */
    public function getCreatedAt($unixtime = false)
    {
        if ($unixtime and $this->created_at instanceof DateTime) {
            return $this->created_at->getTimestamp();
        }

        return $this->created_at;
    }

    public function setCreatedAt(?DateTime $created_at): void
    {
        $this->created_at = $created_at;
    }

    public function getUuid(): ?UuidInterface
    {
        return $this->uuid;
    }
}
