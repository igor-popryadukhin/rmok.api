<?php

namespace Src\Component\CommandBus;

use Src\Component\CommandBus\Input\InputInterface;

/**
 * CommandBusValidator
 */
interface CommandBusValidator
{
    /**
     * @param InputInterface $input
     * @return mixed
     */
    public function validate(InputInterface $input);
}