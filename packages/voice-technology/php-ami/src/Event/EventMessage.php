<?php

namespace PHPAMI\Event;

use PHPAMI\IncomingMessage;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class EventMessage extends IncomingMessage
{
    /**
     * Returns key 'Event'.
     */
    public function getName(): ?string
    {
        return $this->getKey('Event');
    }
}
