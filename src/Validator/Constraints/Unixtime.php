<?php

namespace Src\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * Unixtime
 */
class Unixtime extends Constraint
{
    public $message = "Invalid unixtime";
}