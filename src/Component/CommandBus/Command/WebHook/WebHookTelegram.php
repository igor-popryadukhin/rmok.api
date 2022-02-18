<?php

namespace App\Component\CommandBus\Command\WebHook;

use App\Component\CommandBus\{AbstractCommand, CommandBusHandleInterface, Input\InputInterface, Output\OutputInterface};

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class WebHookTelegram
    extends AbstractCommand
    implements CommandBusHandleInterface
{

    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Doctrine\DBAL\Exception\DriverException
     * @throws \App\Exception\Http\ConflictException
     * @throws \App\Exception\Http\InternalServerError
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        // TODO: Webhook telegram handler
    }
}