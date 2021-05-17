<?php

namespace Src\Validator\PropertyValidator\Constraints;

use Exception;
use libphonenumber\PhoneNumberUtil;
use Src\Validator\PropertyValidator\ConstraintBuilder;
use Src\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class ContactTagScheme
 *
 * @package Src\Validator\PropertyValidator\Constraints
 */
class ContactTagScheme implements ConstraintInterface
{
    /**
     * @param ConstraintBuilder $builder
     * @param null              $options
     */
    public function build(ConstraintBuilder $builder, $options = null)
    {
        $builder->add("name", [
            new Assert\Length(["max" => 50, "min" => 1])
        ]);

        $builder->add("color", [
            new Assert\Length(["max" => 9])
        ]);

    }


    /**
     * @param string $text
     * @param string $defaultRegion
     *
     * @return bool
     */
    private function ValidatePhoneNumber(string $text, $defaultRegion = "RU"): bool
    {
        $util = PhoneNumberUtil::getInstance();
        try {
            return $util->isValidNumber($util->parse($text, $defaultRegion));
        } catch (Exception $exception) {
            return false;
        }
    }
}