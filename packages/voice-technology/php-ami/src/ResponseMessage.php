<?php

namespace PHPAMI;

use PHPAMI\Event\EventMessage;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ResponseMessage extends IncomingMessage
{
    /**
     * Child events.
     *
     * @var EventMessage[]
     */
    protected array $events;

    /**
     * Is this response completed? (with all its events).
     */
    protected bool $completed;

    /**
     * Constructor.
     *
     * @param string $rawContent literal message as received from ami
     *
     * @return void
     */
    public function __construct($rawContent)
    {
        parent::__construct($rawContent);
        $this->events = [];
        $this->completed = !$this->isList();
    }

    /**
     * Serialize function.
     *
     * @return string[]
     */
    public function __sleep()
    {
        $ret = parent::__sleep();
        $ret[] = 'completed';
        $ret[] = 'events';

        return $ret;
    }

    /**
     * True if this response is complete. A response is considered complete
     * if it"s not a list OR it"s a list with its last child event containing
     * an EventList = Complete.
     *
     * @return bool
     */
    public function isComplete()
    {
        return $this->completed;
    }

    /**
     * Adds an event to this response.
     *
     * @param EventMessage $event child event to add
     *
     * @return void
     */
    public function addEvent(EventMessage $event)
    {
        $this->events[] = $event;
        if (false !== stristr($event->getEventList(), 'complete')
            || false !== stristr($event->getName(), 'complete')
            || false !== stristr($event->getName(), 'complete')
            || false !== stristr($event->getName(), 'DBGetResponse')
        ) {
            $this->completed = true;
        }
    }

    /**
     * Returns all associated events for this response.
     *
     * @return EventMessage[]
     */
    public function getEvents()
    {
        return $this->events;
    }

    /**
     * Checks if the Response field has the word Error in it.
     *
     * @return bool
     */
    public function isSuccess()
    {
        return false === stristr($this->getKey('Response'), 'Error');
    }

    /**
     * Returns true if this response contains the key EventList with the
     * word "start" in it. Another way is to have a Message key, like:
     * Message: Result will follow.
     *
     * @return bool
     */
    public function isList()
    {
        return
            false !== mb_stristr($this->getKey('EventList') ?? '', 'start')
            || false !== mb_stristr($this->getMessage() ?? '', 'follow');
    }

    /**
     * Returns key: "Privilege".
     *
     * @return string
     */
    public function getMessage()
    {
        return $this->getKey('Message');
    }

    /**
     * Sets an action id. This should not be necessary, but asterisk sometimes
     * decides to not send the Response: or Event: headers.
     *
     * @param string $actionId new ActionId
     *
     * @return void
     */
    public function setActionId($actionId)
    {
        $this->setKey('ActionId', $actionId);
    }
}
