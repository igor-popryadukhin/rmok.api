<?php

namespace App\Validator\PropertyValidator\Constraints;

use App\Validator\PropertyValidator\ConstraintBuilder;
use App\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class PBXConfigScheme.
 */
class OpenApiGetUsersScheme implements ConstraintInterface
{
    public function build(ConstraintBuilder $builder, $options = null)
    {
        $builder->add('all', [
            new Assert\NotBlank(),
        ]);

        if (false == $options['variant']) {
            $builder->add('project_id', [
                new Assert\NotBlank(),
            ]);
        } else {
            $builder->add('project_id', [new Assert\Optional()]);
        }

        $builder->add('offset', [new Assert\Optional()]);
        $builder->add('count', [new Assert\Optional()]);
    }
}
