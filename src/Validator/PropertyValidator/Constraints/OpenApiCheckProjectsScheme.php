<?php

namespace Src\Validator\PropertyValidator\Constraints;

use Src\Validator\PropertyValidator\ConstraintBuilder;
use Src\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;
/**
 * Class PBXConfigScheme
 *
 * @package Src\Validator\ConstrainsScheme
 */
class OpenApiCheckProjectsScheme implements ConstraintInterface
{

    public function build(ConstraintBuilder $builder, $options = null)
    {
        $builder->add("id", [
            new Assert\NotBlank()
        ]);
    }
}