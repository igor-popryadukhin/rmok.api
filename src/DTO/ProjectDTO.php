<?php

namespace Src\DTO;
/**
 *
 */
class ProjectDTO
{
    private int $id;
    private ?string $name;

    public function __construct(
        int $id,
        ?string $name
    )
    {
        $this->id = $id;
        $this->name = $name;
    }

    /**
     * @return int
     */
    public function getId(): int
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