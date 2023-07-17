<?php

namespace App\Component\CommandBus;

use App\Component\CommandBus\Input\InputInterface;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * CommandBusValidator.
 */
interface CommandBusValidator
{
    public function validate(InputInterface $input): ConstraintViolationListInterface;
}
