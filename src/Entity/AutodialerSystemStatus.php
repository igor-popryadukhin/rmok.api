<?php

namespace App\Entity;

use App\Repository\AutodialerSystemStatusRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Справочник системных статусов.
 */
#[ORM\Table(name: 'autodialers_system_statuses')]
#[ORM\Entity(repositoryClass: AutodialerSystemStatusRepository::class)]
class AutodialerSystemStatus
{
    /**
     * Уникальный код.
     */
    #[ORM\Id]
    #[ORM\Column(type: 'string')]
    private string $code;

    /**
     * Наименование статуса.
     */
    #[ORM\Column(type: 'string', nullable: false)]
    private ?string $name;

    public function __construct(string $code, string $name)
    {
        $this->code = $code;
        $this->name = $name;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getName(): string
    {
        return $this->name;
    }
}
