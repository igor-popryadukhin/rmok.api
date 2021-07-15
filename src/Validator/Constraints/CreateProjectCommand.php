<?php

namespace Src\Validator\Constraints;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Create new project.
 *
 * @property string $name        Project name.
 * @property string $description Description.
 */
class CreateProjectCommand
{
    /**
     * @Assert\NotBlank()
     * @Assert\Length(max = "100")
     */
    public $name;

    /**
     * @Assert\Length(max = "100")
     */
    public $description;
}