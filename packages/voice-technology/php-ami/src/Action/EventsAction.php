<?php

namespace PHPAMI\Action;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class EventsAction extends ActionMessage
{
    public function __construct(string $eventMask)
    {
        parent::__construct(Action: 'Events');
        $this->setKey('EventMask', $eventMask);
    }
}
