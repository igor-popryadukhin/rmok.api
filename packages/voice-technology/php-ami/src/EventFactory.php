<?php

namespace PHPAMI;

use PHPAMI\Event\UnknownEvent;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class EventFactory
{
    /**
     * This is our factory method.
     *
     * @param string $message literall message as received from ami
     *
     * @return mixed|\PHPAMI\Event\UnknownEvent
     *
     * @throws \PHPAMI\Exception\PHPAMIException
     */
    public static function createFromRaw(string $message): mixed
    {
        $eventStart = strpos($message, 'Event: ') + 7;
        $eventEnd = strpos($message, Message::EOL, $eventStart);
        if (false === $eventEnd) {
            $eventEnd = strlen($message);
        }
        $name = substr($message, $eventStart, $eventEnd - $eventStart);
        $parts = explode('_', $name);
        $totalParts = count($parts);
        for ($i = 0; $i < $totalParts; ++$i) {
            $parts[$i] = ucfirst($parts[$i]);
        }
        $name = implode('', $parts);
        $className = '\\PHPAMI\\Event\\'.$name.'Event';
        if (class_exists($className, true)) {
            return new $className($message);
        }

        return new UnknownEvent($message);
    }

    /**
     * Constructor. Nothing to see here, move along.
     *
     * @return void
     */
    public function __construct()
    {
    }
}
