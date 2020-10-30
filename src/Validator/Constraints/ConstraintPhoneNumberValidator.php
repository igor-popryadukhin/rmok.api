<?php


namespace App\Validator\Constraints;


use Exception;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

/**
 * Class ConstraintPhoneNumber
 * @package App\Validator
 */
class ConstraintPhoneNumberValidator extends ConstraintValidator
{
    /**
     * @param mixed $value
     * @param Constraint $constraint
     */
    public function validate($value, Constraint $constraint)
    {
        if (!$this->ValidatePhoneNumber($value)) {
            $this->context->buildViolation($constraint->message)
                ->addViolation();
        }
    }

    /**
     * @param string $text
     * @param null $defaultRegion
     * @return bool
     */
    private function ValidatePhoneNumber(string $text, $defaultRegion = null): bool {
        $util = PhoneNumberUtil::getInstance();
        try {
            return $util->isValidNumber($util->parse($text, $defaultRegion));
        } catch (Exception $exception) {
            return false;
        }
    }
}
