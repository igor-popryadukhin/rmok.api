<?php

namespace Src\Component\CommandBus;

use Src\Component\CommandBus\Input\InputInterface;

/**
 * CommandBusBeforeHandle
 */
interface CommandBusBeforeHandle
{
    /**
     * @param InputInterface $input
     * @return mixed
     */
    public function beforeHandle(InputInterface $input);
}