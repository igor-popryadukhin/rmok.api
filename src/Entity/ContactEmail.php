<?php

namespace Src\Entity;

use Doctrine\ORM\Mapping as ORM;
use Src\Repository\ContactEmailRepository;

/**
 * @ORM\Entity(repositoryClass=ContactEmailRepository::class)
 * @ORM\Table(name="contacts_emails")
 */
class ContactEmail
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
     * @ORM\Column(type="string", length=255)
     */
    private ?string $value;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $label;

    /**
     * @var Contact|null
     * @ORM\ManyToOne(targetEntity="Contact", cascade={"persist"}, inversedBy="emails")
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
     * @param $label
     */
    public function setLabel($label): void
    {
        $this->label = $label;
    }

    /**
     * @return mixed
     */
    public function getLabel()
    {
        return $this->label;
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }
}
