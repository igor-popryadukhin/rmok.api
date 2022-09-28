<?php

namespace PHPAMI\Event;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class QueueMemberEvent extends EventMessage
{
    /**
     * Returns key 'Event'.
     */
    public function getName(): string
    {
        return $this->getKey('Event');
    }

    public function isPaused(): bool
    {
        return (bool) (int) $this->getKey('Paused');
    }

    public function pausedReason(): string
    {
        return (string) $this->getKey('PausedReason');
    }

    public function inCall(): bool
    {
        return (bool) (int) $this->getKey('InCall');
    }

    public function getStatus(): string
    {
        return match ($this->getKey('Status')) {
            1 => 'not_inuse',
            2 => 'in_use',
            3 => 'busy',
            4 => 'invalid',
            5 => 'unavailable',
            6 => 'ringing',
            7 => 'ring_in_use',
            8 => 'on_hold',
            default => 'unknown',
        };
    }
}
