<?php

namespace PHPAMI\Event;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class QueueSummaryEvent extends EventMessage
{
    /**
     * Returns key 'Event'.
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->getKey("Event");
    }
}