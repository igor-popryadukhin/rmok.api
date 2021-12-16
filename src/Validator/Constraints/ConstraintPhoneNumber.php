<?php


namespace App\Validator\Constraints;


use Symfony\Component\Validator\Constraint;

/**
 * Class ConstraintPhoneNumber
 *
 * @package App\Validator
 * @Annotation
 */
class ConstraintPhoneNumber extends Constraint
{
    public $message = "Invalid number format";
    public $defaultRegion = "RU";
}
