<?php

namespace Src\Component\Autodialer\MessageHandler;

use Src\Component\Autodialer\Message\StatsOnline;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class StatsOnlineHandler implements MessageHandlerInterface
{
    /**
     * @param \Src\Component\Autodialer\Message\StatsOnline $message
     *
     * @return void
     */
    public function __invoke(StatsOnline $message)
    {
        // TODO: Implement __invoke() method.
    }
}