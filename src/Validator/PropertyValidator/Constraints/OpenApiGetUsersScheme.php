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
class OpenApiGetUsersScheme implements ConstraintInterface
{

    public function build(ConstraintBuilder $builder, $options = null)
    {
        $builder->add("all", [
            new Assert\NotBlank()
        ]);

        if ($options['variant'] == false) {
            $builder->add("project_id", [
                new Assert\NotBlank()
            ]);
        } else {
            $builder->add("project_id", [new Assert\Optional()]);
        }

        $builder->add("offset", [new Assert\Optional()]);
        $builder->add("count", [new Assert\Optional()]);
    }
}