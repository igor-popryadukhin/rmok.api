<?php

namespace PHPAMI\Action;

/**
 * Делает участника очереди временно недоступным.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class QueuePauseAction extends ActionMessage
{
    public function __construct(
        string $interface,
        bool $paused = true,
        ?string $queue = null,
        ?string $reason = null
    ) {
        parent::__construct(Action: 'QueuePause');

        $this->setKey('Interface', $interface);
        $this->setKey('Paused', $paused ? 'true' : 'false');

        if ($queue) {
            $this->setKey('Queue', $queue);
        }
        if ($reason) {
            $this->setKey('Reason', $reason);
        }
    }
}
