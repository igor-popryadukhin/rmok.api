<?php

namespace App\Entity;

use App\Repository\PhoneNumberResourceRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

#[ORM\Table(name: 'phone_numbers_resources')]
#[ORM\Index(columns: ['zone_number', 'phone_number_start', 'phone_number_end'])]
#[ORM\Entity(repositoryClass: PhoneNumberResourceRepository::class)]
class PhoneNumberResource
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\Column(type: 'integer', length: 3)]
    private ?int $zone_number;

    #[ORM\Column(type: 'bigint')]
    private ?int $phone_number_start;

    #[ORM\Column(type: 'bigint')]
    private ?int $phone_number_end;

    #[ORM\Column(type: 'string', length: 60)]
    private ?string $operator_name;

    #[ORM\Column(type: 'string', length: 160)]
    private ?string $region;

    /**
     * Временная зона.
     */
    #[ORM\ManyToOne(targetEntity: 'TimeZone')]
    private ?TimeZone $timezone = null;

    #[ORM\Column(type: 'datetime')]
    private ?DateTime $created_at;

    public function __construct(
        int $zone_number,
        int $phone_number_start,
        int $phone_number_end,
        string $operator_name,
        string $region,
        TimeZone $timezone,
    ) {
        $this->zone_number = $zone_number;
        $this->phone_number_start = $phone_number_start;
        $this->phone_number_end = $phone_number_end;
        $this->operator_name = $operator_name;
        $this->region = $region;
        $this->timezone = $timezone;

        $this->created_at = new DateTime();
    }

    /**
     * @return Uuid|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getZoneNumber(): ?int
    {
        return $this->zone_number;
    }

    /**
     * @return $this
     */
    public function setZoneNumber(int $zone_number): self
    {
        $this->zone_number = $zone_number;

        return $this;
    }

    public function getPhoneNumberStart(): ?string
    {
        return $this->phone_number_start;
    }

    /**
     * @return $this
     */
    public function setPhoneNumberStart(string $phone_number_start): self
    {
        $this->phone_number_start = $phone_number_start;

        return $this;
    }

    public function getPhoneNumberEnd(): ?string
    {
        return $this->phone_number_end;
    }

    /**
     * @return $this
     */
    public function setPhoneNumberEnd(string $phone_number_end): self
    {
        $this->phone_number_end = $phone_number_end;

        return $this;
    }

    public function getOperatorName(): ?string
    {
        return $this->operator_name;
    }

    /**
     * @return $this
     */
    public function setOperatorName(string $operator_name): self
    {
        $this->operator_name = $operator_name;

        return $this;
    }

    public function getRegion(): ?string
    {
        return $this->region;
    }

    /**
     * @return $this
     */
    public function setRegion(string $region): self
    {
        $this->region = $region;

        return $this;
    }

    /**
     * @return DateTime|int
     */
    public function getCreatedAt($timestamp = false)
    {
        if ($timestamp and $this->created_at instanceof DateTime) {
            return $this->created_at->getTimestamp();
        }

        return $this->created_at;
    }

    public function setCreatedAt(?DateTime $created_at): void
    {
        $this->created_at = $created_at;
    }

    public function getTimezone(): ?TimeZone
    {
        return $this->timezone;
    }

    public function setTimezone(TimeZone $timezone): void
    {
        $this->timezone = $timezone;
    }
}
