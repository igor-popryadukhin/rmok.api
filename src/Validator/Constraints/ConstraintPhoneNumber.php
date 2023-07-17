<?php

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * Class ConstraintPhoneNumber.
 *
 * @Annotation
 */
class ConstraintPhoneNumber extends Constraint
{
    public $message = 'Invalid number format';
    public $defaultRegion = 'RU';
}
