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
 *      columns={"user_id", "contact_id", "rating"}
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
     *
     * @Assert\NotBlank()
     * @ORM\ManyToOne(targetEntity="User")
     */
    private ?User $user;

    /**
     * @Assert\NotBlank()
     * @ORM\Column(type="integer")
     */
    private ?int $rating;

    /**
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $description;


    /**
     * @var string|null
     * @ORM\Column(type="string", length=18, nullable=true)
     */
    private ?string $country;

    /**
     *
     * @Assert\NotBlank()
     * @ORM\ManyToOne(targetEntity="Contact")
     */
    private ?Contact $contact;

    /**
     * CallQuality constructor
     */
    public function __construct()
    {
        $this->created_at = new DateTime();
    }

    /**
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $created_at;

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
    public function getUser(): ?User
    {
        return $this->user;
    }

    /**
     * @param User|null $user
     *
     * @return CommunicationQuality
     */
    public function setUser(?User $user): CommunicationQuality
    {
        $this->user = $user;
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
     * @return string|null
     */
    public function getCountry(): ?string
    {
        return $this->country;
    }

    /**
     * @param string|null $country
     */
    public function setCountry(?string $country): void
    {
        $this->country = $country;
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
}
