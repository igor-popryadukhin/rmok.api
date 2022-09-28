<?php

namespace App\Entity;

use App\Repository\ContactTagRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'contacts_tags')]
#[ORM\Entity(repositoryClass: ContactTagRepository::class)]
#[ORM\Cache('NONSTRICT_READ_WRITE')]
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

    #[ORM\ManyToOne(targetEntity: Contact::class, inversedBy: 'tags')]
    private Contact|null $contact;

    /**
     * Организация.
     */
    #[ORM\ManyToOne(targetEntity: 'Organization', fetch: 'LAZY')]
    private ?Organization $organization;

    /**
     * ContactTag constructor.
     */
    public function __construct(string $name, string $color, Contact $contact)
    {
        $this->name = $name;
        $this->color = $color;
        $this->contact = $contact;
        $this->organization = $contact->getOrganization();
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

    public function setOrganization(?Organization $organization): void
    {
        $this->organization = $organization;
    }

    /**
     * @return Contact|null
     */
    public function getContact()
    {
        return $this->contact;
    }
}
