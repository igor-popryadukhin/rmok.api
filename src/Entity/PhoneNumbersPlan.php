<?php

namespace App\Entity;

use App\Repository\PhoneNumbersPlanRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=PhoneNumbersPlanRepository::class)
 * @ORM\Table(name="phone_numbers_plan", indexes={
 *     @ORM\Index(name="search_region_idx", columns={"zone_number", "phone_number_start", "phone_number_end"})
 * })
 */
class PhoneNumbersPlan
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * @ORM\Column(type="integer", length=3)
     */
    private ?int $zone_number;

    /**
     * @ORM\Column(type="bigint")
     */
    private ?string $phone_number_start;

    /**
     * @ORM\Column(type="bigint")
     */
    private ?string $phone_number_end;

    /**
     * @ORM\Column(type="string", length=60)
     */
    private ?string $operator_name;

    /**
     * @ORM\Column(type="string", length=160)
     */
    private ?string $region;

    /**
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $created_at;

    /**
     * Временная зона.
     *
     * @ORM\ManyToOne (targetEntity="TimeZone")
     */
    private ?TimeZone $timezone = null;

    /**
     *  constructor.
     */
    public function __construct()
    {
        $this->created_at = new DateTime();
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return int|null
     */
    public function getZoneNumber(): ?int
    {
        return $this->zone_number;
    }

    /**
     * @param int $zone_number
     *
     * @return $this
     */
    public function setZoneNumber(int $zone_number): self
    {
        $this->zone_number = $zone_number;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getPhoneNumberStart(): ?string
    {
        return $this->phone_number_start;
    }

    /**
     * @param string $phone_number_start
     *
     * @return $this
     */
    public function setPhoneNumberStart(string $phone_number_start): self
    {
        $this->phone_number_start = $phone_number_start;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getPhoneNumberEnd(): ?string
    {
        return $this->phone_number_end;
    }

    /**
     * @param string $phone_number_end
     *
     * @return $this
     */
    public function setPhoneNumberEnd(string $phone_number_end): self
    {
        $this->phone_number_end = $phone_number_end;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getOperatorName(): ?string
    {
        return $this->operator_name;
    }

    /**
     * @param string $operator_name
     *
     * @return $this
     */
    public function setOperatorName(string $operator_name): self
    {
        $this->operator_name = $operator_name;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getRegion(): ?string
    {
        return $this->region;
    }

    /**
     * @param string $region
     *
     * @return $this
     */
    public function setRegion(string $region): self
    {
        $this->region = $region;

        return $this;
    }

    /**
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
     * @param DateTime|null $created_at
     */
    public function setCreatedAt(?DateTime $created_at): void
    {
        $this->created_at = $created_at;
    }

    /**
     * @return \App\Entity\TimeZone|null
     */
    public function getTimezone(): ?TimeZone
    {
        return $this->timezone;
    }

    /**
     * @param \App\Entity\TimeZone $timezone
     *
     * @return void
     */
    public function setTimezone(TimeZone $timezone): void
    {
        $this->timezone = $timezone;
    }
}
