<?php

namespace App\Validator\PropertyValidator\Constraints;

use App\Validator\PropertyValidator\ConstraintBuilder;
use App\Validator\PropertyValidator\ConstraintInterface;
use Exception;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class ContactTagScheme.
 */
class ContactTagScheme implements ConstraintInterface
{
    /**
     * @param null $options
     */
    public function build(ConstraintBuilder $builder, $options = null)
    {
        $builder->add('name', [
            new Assert\Length(['max' => 50, 'min' => 1]),
        ]);

        $builder->add('color', [
            new Assert\Length(['max' => 9]),
        ]);
    }

    /**
     * @param string $defaultRegion
     */
    private function ValidatePhoneNumber(string $text, $defaultRegion = 'RU'): bool
    {
        $util = PhoneNumberUtil::getInstance();
        try {
            return $util->isValidNumber($util->parse($text, $defaultRegion));
        } catch (Exception $exception) {
            return false;
        }
    }
}
