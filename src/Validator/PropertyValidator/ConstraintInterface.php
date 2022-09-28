<?php

namespace App\Validator\PropertyValidator;

/**
 * Interface ConstraintInterface.
 */
interface ConstraintInterface
{
    public function build(ConstraintBuilder $builder, $options = null);
}
