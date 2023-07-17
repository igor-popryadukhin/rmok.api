<?php

namespace App\Entity;

use App\Repository\ContactDetailsRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Контактные данные.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
#[ORM\Table(name: 'contacts_details')]
#[ORM\Index(columns: ['value', 'type'])]
#[ORM\Entity(repositoryClass: ContactDetailsRepository::class)]
class ContactDetails
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    /**
     * Тип контакта.
     */
    #[ORM\Column(name: '`type`', type: 'contact_details_type', nullable: true)]
    private ?string $type;

    /**
     * Метка.
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $label = null;

    /**
     * Произвольные данные.
     */
    #[ORM\Column(type: 'string', length: 255)]
    private ?string $value;

    /**
     * Контакт.
     */
    #[ORM\ManyToOne(targetEntity: 'Contact', cascade: ['persist'], inversedBy: 'contact_details')]
    private ?Contact $contact;

    public function __construct(
        Contact $contact,
        string $type,
        string $value
    ) {
        $this->contact = $contact;
        $this->type = $type;
        $this->value = $value;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): void
    {
        $this->type = $type;
    }

    public function getValue(): ?string
    {
        return $this->value;
    }

    public function setValue(?string $value): void
    {
        $this->value = $value;
    }

    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    public function setLabel(?string $label): void
    {
        $this->label = $label;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }
}
