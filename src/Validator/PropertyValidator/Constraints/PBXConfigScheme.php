<?php

namespace App\Validator\PropertyValidator\Constraints;

use App\Validator\PropertyValidator\ConstraintBuilder;
use App\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class PBXConfigScheme
 *
 * @package App\Validator\ConstrainsScheme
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