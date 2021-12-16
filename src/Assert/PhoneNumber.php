<?php


namespace App\Assert;


use Symfony\Component\Validator\Constraint;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 * @Annotation
 */
class PhoneNumber extends Constraint
{
    public string $message = "Invalid phone number format";
    public string $defaultRegion = "RU";
}
