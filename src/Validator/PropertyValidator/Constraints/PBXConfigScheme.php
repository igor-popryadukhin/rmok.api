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
class PBXConfigScheme implements ConstraintInterface
{

    public function build(ConstraintBuilder $builder, $options = null)
    {
        $builder->add("display_name", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\NotBlank()
                ]
            ])
        ]);
        $builder->add("login", []);
        $builder->add("password", []);
        $builder->add("port", [
            new Assert\Positive()
        ]);
        $builder->add("server", []);
    }
}