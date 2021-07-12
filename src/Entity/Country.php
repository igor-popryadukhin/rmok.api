<?php

namespace Src\Entity;

use Doctrine\ORM\Mapping as ORM;
use Src\Repository\CountryRepository;

/**
 * @ORM\Table(name="countries")
 * @ORM\Entity(repositoryClass=CountryRepository::class)
 */
class Country
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private ?string $name;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private ?string $name_eng;

    /**
     * @ORM\Column(type="string", length=24)
     */
    private ?string $code;

    /**
     * @ORM\Column(type="string", length=120)
     */
    private ?string $calling_code;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private ?string $region;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getNameEng(): ?string
    {
        return $this->name_eng;
    }

    public function setNameEng(string $name_eng): self
    {
        $this->name_eng = $name_eng;

        return $this;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): self
    {
        $this->code = $code;

        return $this;
    }

    public function getCallingCode(): ?string
    {
        return $this->calling_code;
    }

    public function setCallingCode(string $calling_code): self
    {
        $this->calling_code = $calling_code;

        return $this;
    }

    public function getRegion(): ?string
    {
        return $this->region;
    }

    public function setRegion(string $region): self
    {
        $this->region = $region;

        return $this;
    }
}
