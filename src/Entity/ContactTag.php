<?php

namespace Src\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Src\Repository\ContactTagRepository;

/**
 * @ORM\Entity(repositoryClass=ContactTagRepository::class)
 * @ORM\Table(name="contacts_tags")
 * @ORM\Cache("NONSTRICT_READ_WRITE")
 */
class ContactTag
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private int $id;

    /**
     * Наименование тега
     *
     * @ORM\Column(type="string", length=255)
     */
    private ?string $name;

    /**
     * Цвет тега
     *
     * @ORM\Column(type="string", nullable=true, length=9)
     */
    private ?string $color;

    /**
     * @var Contact
     * @ORM\ManyToMany(targetEntity="Contact", mappedBy="tags", cascade={"persist"})
     */
    private $contact;

    /**
     * Организация
     *
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization", fetch="LAZY")
     */
    private ?Organization $organization;

    /**
     * ContactTag constructor.
     */
    public function __construct()
    {
        $this->contact = new ArrayCollection();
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
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * @param string|null $name
     */
    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    /**
     * @return string|null
     */
    public function getColor(): ?string
    {
        return $this->color;
    }

    /**
     * @param string|null $color
     */
    public function setColor(?string $color): void
    {
        $this->color = strtoupper($color);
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
     * @return ArrayCollection|Contact|null
     */
    public function getContact()
    {
        return $this->contact;
    }

    /**
     * @param Contact $contact
     *
     * @return $this
     */
    public function setContact(Contact $contact): self
    {
        if (!$this->contact->contains($contact)) {
            $this->contact[] = $contact;
            $contact->addTags($this);
        }

        return $this;
    }

    /**
     * @param Contact $contact
     *
     * @return $this
     */
    public function removeContact(Contact $contact): self
    {
        if ($this->contact->contains($contact)) {
            $this->contact->removeTags($contact);
            $contact->removeTags($this);
        }

        return $this;
    }
}
