<?php

namespace Src\Component\CommandBus;

use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;

/**
 * CommandBusHandleInterface
 */
interface CommandBusHandleInterface
{
    /**
     * @return void
     */
    public function handle(InputInterface $input, OutputInterface $output);
}