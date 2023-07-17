<?php

namespace App\Entity;

use App\Repository\CommunicationQualityRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Table(name: 'communication_quality')]
#[ORM\Index(columns: ['owner_id', 'contact_id', 'rating'])]
#[ORM\Entity(repositoryClass: CommunicationQualityRepository::class)]
class CommunicationQuality
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    /**
     * Оценка.
     */
    #[Assert\NotBlank]
    #[ORM\Column(type: 'integer')]
    private ?int $rating;

    /**
     * Комментарий к записи.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $comment;

    #[Assert\NotBlank]
    #[ORM\ManyToOne(targetEntity: 'User')]
    private ?User $owner;

    #[Assert\NotBlank]
    #[ORM\ManyToOne(targetEntity: 'Contact')]
    private ?Contact $contact;

    /**
     * Страна оценки качества.
     */
    #[Assert\NotBlank]
    #[ORM\ManyToOne(targetEntity: 'Country')]
    private ?Country $country;

    #[ORM\Column(type: 'datetime')]
    private ?DateTime $created_at;

    /**
     * CallQuality constructor.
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

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): self
    {
        $this->comment = $comment;

        return $this;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): CommunicationQuality
    {
        $this->owner = $owner;

        return $this;
    }

    /**
     * @param bool $timestamp
     *
     * @return DateTime|int
     */
    public function getCreatedAt($timestamp = false)
    {
        if ($timestamp and $this->created_at instanceof DateTime) {
            return $this->created_at->getTimestamp();
        }

        return $this->created_at;
    }

    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    public function setContact(?Contact $contact): CommunicationQuality
    {
        $this->contact = $contact;

        return $this;
    }

    public function getCountry(): ?Country
    {
        return $this->country;
    }

    public function setCountry(?Country $country): void
    {
        $this->country = $country;
    }
}
