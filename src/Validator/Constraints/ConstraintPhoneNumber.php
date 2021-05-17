<?php


namespace Src\Validator\Constraints;


use Symfony\Component\Validator\Constraint;

/**
 * Class ConstraintPhoneNumber
 *
 * @package Src\Validator
 * @Annotation
 */
class ConstraintPhoneNumber extends Constraint
{
    public $message = "Invalid number format";
    public $defaultRegion = "RU";
}
