<?php

namespace App\Entity;

use App\Repository\ContactTypeRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=ContactTypeRepository::class)
 * @ORM\Table(name="contacts_types")
 */
class ContactType
{
    /**
     * @ORM\Id
     * @ORM\Column(type="string", length=100)
     */
    private ?string $id;

    /**
     * @return string|null
     */
    public function getId(): ?string
    {
        return $this->id;
    }

    /**
     * @param string|null $id
     */
    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    /**
     * ContactType constructor.
     * @param string $label
     */
    public function __construct(string $label = "")
    {
        $this->id = $label;
    }
}
