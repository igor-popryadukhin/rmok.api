<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 *
 *
 * @ORM\Entity
 * @ORM\Table(name="contacts_messengers",
 *     uniqueConstraints={
 *          @ORM\UniqueConstraint(
 *                 columns={"contact_id"}
 *          )
 *     }
 * )
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactMessenger
{
    /**
     * @var int|null
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * Контакт.
     *
     * @var Contact|null
     * @ORM\ManyToOne(targetEntity="Contact", cascade={"ALL"})
     */
    private ?Contact $contact;

    /**
     * Контактные данные контакта.
     *
     * @var \App\Entity\ContactDetails|null
     * @ORM\ManyToOne(targetEntity="ContactDetails", cascade={"ALL"})
     */
    private ?ContactDetails $contact_details;

    /**
     * Мессенджер.
     *
     * @var ChatMessenger|null
     * @ORM\ManyToOne(targetEntity="ChatMessenger", cascade={"ALL"})
     */
    private ?ChatMessenger $messenger;

    /**
     * @param \App\Entity\Contact        $contact
     * @param \App\Entity\ContactDetails $contact_details
     * @param \App\Entity\ChatMessenger  $messenger
     */
    public function __construct(
        Contact        $contact,
        ContactDetails $contact_details,
        ChatMessenger  $messenger,
    )
    {
        $this->contact = $contact;
        $this->contact_details = $contact_details;
        $this->messenger = $messenger;
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return \App\Entity\ContactDetails|null
     */
    public function getContactDetails(): ?ContactDetails
    {
        return $this->contact_details;
    }

    /**
     * @param \App\Entity\ContactDetails|null $contact_details
     */
    public function setContactDetails(?ContactDetails $contact_details): void
    {
        $this->contact_details = $contact_details;
    }

    /**
     * @return \App\Entity\Contact|null
     */
    public function getContact(): ?Contact
    {
        return $this->contact;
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
}
