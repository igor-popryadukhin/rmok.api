<?php

namespace App\Component\CommandBus\Command\WebHook;

use App\Component\CommandBus;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class WebHookTelegram extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface
{
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        // TODO: Webhook telegram handler
    }
}
