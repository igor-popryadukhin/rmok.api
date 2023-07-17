<?php

namespace App\Entity;

use App\Repository\ContactTagRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;

#[ORM\Table(name: 'contacts_tags')]
#[ORM\Entity(repositoryClass: ContactTagRepository::class)]
class ContactTag
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    /**
     * Наименование тега.
     */
    #[ORM\Column(type: 'string', length: 255)]
    private ?string $name;

    /**
     * Цвет тега.
     */
    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $color;

    #[ORM\ManyToMany(targetEntity: Contact::class, inversedBy: 'tags')]
    private ArrayCollection|PersistentCollection $contacts;

    /**
     * Организация.
     */
    #[ORM\ManyToOne(targetEntity: 'Organization', fetch: 'LAZY')]
    private ?Organization $organization;

    public function __construct(string $name, string $color, Organization $organization)
    {
        $this->name = $name;
        $this->color = $color;
        $this->organization = $organization;

        $this->contacts = new ArrayCollection();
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

    public function getColor(): ?string
    {
        return $this->color;
    }

    public function setColor(?string $color): void
    {
        $this->color = strtoupper($color);
    }

    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    public function getContacts(): ArrayCollection|PersistentCollection
    {
        return $this->contacts;
    }
}
