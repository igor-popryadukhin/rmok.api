<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\ContactDetailsRepository;

/**
 * Контактные данные.
 *
 * @ORM\Entity(repositoryClass=ContactDetailsRepository::class)
 * @ORM\Table(name="contacts_details", indexes={
 *     @ORM\Index(columns={"value_hash"})
 *    })
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactDetails
{
    /**
     * @var int|null
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * Тип контакта.
     *
     * @var string|null
     * @ORM\Column(name="`type`", type="contact_details_type", nullable=true)
     */
    private ?string $type;

    /**
     * Метка.
     *
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $label;

    /**
     * Произвольные данные.
     *
     * @var string|null
     * @ORM\Column(type="string", length=255)
     */
    private ?string $value;

    /**
     * Хэш значение, для построения ключа
     *
     * @var string|null
     * @ORM\Column(type="string", length=32)
     */
    private ?string $value_hash;

    /**
     * Контакт.
     *
     * @var Contact|null
     * @ORM\ManyToOne(targetEntity="Contact", cascade={"persist"}, inversedBy="contact_details")
     */
    private ?Contact $contact;

    /**
     * Мессенджер
     *
     * @ORM\ManyToOne(targetEntity="ChatMessenger")
     */
    private ?ChatMessenger $messenger;

    /**
     * @param \App\Entity\Contact $contact
     * @param string              $type
     * @param string              $value
     */
    public function __construct(
        Contact $contact,
        string $type,
        string $value
    )
    {
        $this->contact = $contact;
        $this->type = $type;
        $this->value = $value;
        $this->value_hash = md5($value);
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
    public function getType(): ?string
    {
        return $this->type;
    }

    /**
     * @param string|null $type
     */
    public function setType(?string $type): void
    {
        $this->type = $type;
    }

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
     * @return \App\Entity\Contact|null
     */
    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    /**
     * @param string|null $label
     */
    public function setLabel(?string $label): void
    {
        $this->label = $label;
    }

    /**
     * @return string|null
     */
    public function getLabel(): ?string
    {
        return $this->label;
    }

    /**
     * @return \App\Entity\ChatMessenger|null
     */
    public function getMessenger(): ?ChatMessenger
    {
        return $this->messenger;
    }

    /**
     * @param \App\Entity\ChatMessenger|null $messenger
     */
    public function setMessenger(?ChatMessenger $messenger): void
    {
        $this->messenger = $messenger;
    }

    /**
     * @return string|null
     */
    public function getValueHash(): ?string
    {
        return $this->value_hash;
    }

}
