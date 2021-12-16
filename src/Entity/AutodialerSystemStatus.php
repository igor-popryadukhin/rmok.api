<?php

namespace App\Entity;

use App\Repository\AutodialerSystemStatusRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Справочник системных статусов.
 *
 * @ORM\Entity(repositoryClass=AutodialerSystemStatusRepository::class)
 * @ORM\Table(name="autodialers_system_statuses")
 */
class AutodialerSystemStatus
{

    /**
     * Уникальный код.
     *
     * @var string
     * @ORM\Id
     * @ORM\Column(type="string")
     */
    private string $code;

    /**
     * Наименование статуса
     *
     * @var string|null
     * @ORM\Column(type="string", nullable=false)
     */
    private ?string $name;


    /**
     * @param string $code
     * @param string $name
     */
    public function __construct(string $code, string $name)
    {
        $this->code = $code;
        $this->name = $name;
    }

    /**
     * @return string
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

}
