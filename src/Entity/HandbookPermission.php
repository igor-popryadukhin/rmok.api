<?php

namespace App\Entity;

use App\Repository\HandbookPermissionRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=HandbookPermissionRepository::class)
 * @ORM\Table(name="handbooks_permissions")
 */
class HandbookPermission
{

    /**
     * @var string|null
     * @ORM\Id
     * @ORM\Column(type="string", length=100)
     */
    private ?string $id;

    /**
     * @var string|null
     * @ORM\Column(type="string", length=255)
     */
    private ?string $name;

    /**
     * Permission constructor.
     *
     * @param string $id Уникальный идентификатор
     * @param string $name Наименование разрешения
     */
    public function __construct(string $id, string $name)
    {
        $this->name = $name;
        $this->id = $id;
    }

    /**
     * @return string|null
     */
    public function getId(): ?string
    {
        return $this->id;
    }

    /**
     * @return string|null
     */
    public function getName(): ?string
    {
        return $this->name;
    }
}
