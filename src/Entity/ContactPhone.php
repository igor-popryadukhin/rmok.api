<?php

namespace App\Entity;

use App\Repository\ContactPhoneRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=ContactPhoneRepository::class)
 * @ORM\Table(name="contacts_phones")
 */
class ContactPhone
{
    /**
     * @var string|null
     * @ORM\Id
     * @ORM\Column(name="value", type="string", length=50)
     */
    private ?string $value;

    /**
     * @ORM\ManyToOne(targetEntity="ContactType", fetch="EAGER")
     */
    private $type;

    /**
     * @var Contact|null
     * @ORM\Id
     * @ORM\ManyToOne(targetEntity="Contact", cascade={"persist"}, inversedBy="phone_numbers")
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
     * @param $type
     */
    public function setType($type): void
    {
        $this->type = $type;
    }

    /**
     * @return mixed
     */
    public function getType()
    {
        return $this->type;
    }
}
