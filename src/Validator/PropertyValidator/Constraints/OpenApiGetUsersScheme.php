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