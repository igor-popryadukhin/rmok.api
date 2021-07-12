<?php

namespace Src\Entity;

use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Src\Repository\CommunicationQualityRepository;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Entity(repositoryClass=CommunicationQualityRepository::class)
 * @ORM\Table(name="communication_quality", indexes={
 *     @ORM\Index(
 *      columns={"owner_id", "contact_id", "rating"}
 *     )
 * })
 */
class CommunicationQuality
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id;

    /**
     * Оценка.
     *
     * @Assert\NotBlank()
     * @ORM\Column(type="integer")
     */
    private ?int $rating;

    /**
     * Дополнительное описание.
     *
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $description;

    /**
     *
     * @Assert\NotBlank()
     * @ORM\ManyToOne(targetEntity="User")
     */
    private ?User $owner;

    /**
     *
     * @Assert\NotBlank()
     * @ORM\ManyToOne(targetEntity="Contact")
     */
    private ?Contact $contact;

    /**
     * Страна оценки качества.
     *
     * @Assert\NotBlank()
     * @ORM\ManyToOne(targetEntity="Country")
     */
    private ?Country $country;

    /**
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $created_at;

    /**
     * CallQuality constructor
     */
    public function __construct()
    {
        $this->created_at = new DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRating(): ?int
    {
        return $this->rating;
    }

    public function setRating(int $rating): self
    {
        $this->rating = $rating;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    /**
     * @return User|null
     */
    public function getOwner(): ?User
    {
        return $this->owner;
    }

    /**
     * @param User|null $owner
     *
     * @return CommunicationQuality
     */
    public function setOwner(?User $owner): CommunicationQuality
    {
        $this->owner = $owner;
        return $this;
    }

    /**
     * @param bool $timestamp
     *
     * @return DateTime|integer
     */
    public function getCreatedAt($timestamp = false)
    {
        if ($timestamp and $this->created_at instanceof DateTime) {
            return $this->created_at->getTimestamp();
        }
        return $this->created_at;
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
     *
     * @return CommunicationQuality
     */
    public function setContact(?Contact $contact): CommunicationQuality
    {
        $this->contact = $contact;
        return $this;
    }

    /**
     * @return Country|null
     */
    public function getCountry(): ?Country
    {
        return $this->country;
    }

    /**
     * @param Country|null $country
     */
    public function setCountry(?Country $country): void
    {
        $this->country = $country;
    }
}
