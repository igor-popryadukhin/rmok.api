<?php

namespace App\Entity;

use App\Repository\ContactEmailRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=ContactEmailRepository::class)
 * @ORM\Table(name="contacts_emails")
 */
class ContactEmail
{
    /**
     * @var string|null
     * @ORM\Id
     * @ORM\Column(type="string", length=255)
     */
    private ?string $value;

    /**
     * @var Contact|null
     * @ORM\Id
     * @ORM\ManyToOne(targetEntity="Contact", inversedBy="emails")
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
     * @return Contact
     */
    public function getContact(): Contact
    {
        return $this->contact;
    }

    /**
     * @param Contact $contact
     */
    public function setContact(Contact $contact): void
    {
        $this->contact = $contact;
    }
}
