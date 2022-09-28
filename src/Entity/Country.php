<?php

namespace App\Entity;

use App\Repository\CountryRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'countries')]
#[ORM\Entity(repositoryClass: CountryRepository::class)]
#[ORM\Cache(usage: 'READ_ONLY')]
class Country
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    /**
     * Наименование страны.
     */
    #[ORM\Column(type: 'string', length: 255)]
    private ?string $name;

    /**
     * Полное наименование страны.
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $full_name;

    /**
     * ISO 3166-1.
     */
    #[ORM\Column(type: 'string', length: 2)]
    private ?string $code;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getFullName(): ?string
    {
        return $this->full_name;
    }

    public function setFullName(?string $full_name): void
    {
        $this->full_name = $full_name;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(?string $code): void
    {
        $this->code = $code;
    }
}
