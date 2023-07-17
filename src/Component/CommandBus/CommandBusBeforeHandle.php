<?php

namespace App\Component\CommandBus;

use App\Component\CommandBus\Input\InputInterface;

/**
 * CommandBusBeforeHandle.
 */
interface CommandBusBeforeHandle
{
    public function beforeHandle(InputInterface $input): void;
}
