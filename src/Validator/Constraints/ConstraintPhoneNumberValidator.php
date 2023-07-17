<?php

namespace App\Validator\Constraints;

use Exception;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

/**
 * Class ConstraintPhoneNumber.
 */
class ConstraintPhoneNumberValidator extends ConstraintValidator
{
    /**
     * @param mixed $value
     */
    public function validate($value, Constraint $constraint)
    {
        if (!$this->ValidatePhoneNumber($value, $constraint->defaultRegion)) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }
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
