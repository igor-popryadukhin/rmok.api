<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * Сводка.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
#[ORM\Table(name: 'autodialers_summary')]
#[ORM\UniqueConstraint(columns: ['autodialer_id', 'key'])]
#[ORM\Entity]
class AutodialerSummary
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: 'Autodialer')]
    private ?Autodialer $autodialer;

    #[ORM\Column(type: 'string')]
    private ?string $key;

    #[ORM\Column(type: 'string')]
    private ?string $title = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $icon = null;

    #[ORM\Column(type: 'string')]
    private ?string $value = null;

    public function __construct(
        Autodialer $autodialer,
        string $title
    ) {
        $this->autodialer = $autodialer;
        $this->title = $title;
    }

    /**
     * @return Uuid|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAutodialer(): ?Autodialer
    {
        return $this->autodialer;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }
}
