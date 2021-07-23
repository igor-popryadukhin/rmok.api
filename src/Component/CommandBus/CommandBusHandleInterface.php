<?php

namespace Src\Component\CommandBus;

use Src\Component\CommandBus\Input\InputInterface;

/**
 * CommandBusHandleInterface
 */
interface CommandBusHandleInterface
{
    /**
     * @return mixed
     */
    public function handle(InputInterface $input);
}