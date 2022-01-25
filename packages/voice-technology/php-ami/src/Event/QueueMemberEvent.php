<?php

namespace PHPAMI\Event;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class QueueMemberEvent extends EventMessage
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

    /**
     *
     * @return bool
     */
    public function isPaused(): bool
    {
        return !!(int)$this->getKey("Paused");
    }

    public function pausedReason(): string
    {
        return (string)$this->getKey("PausedReason");
    }

    /**
     *
     * @return bool
     */
    public function inCall(): bool
    {
        return !!(int)$this->getKey("InCall");
    }

    /**
     *
     * @return string
     */
    public function getStatus(): string
    {
        return match ($this->getKey("Status")) {
            1 => "not_inuse",
            2 => "in_use",
            3 => "busy",
            4 => "invalid",
            5 => "unavailable",
            6 => "ringing",
            7 => "ring_in_use",
            8 => "on_hold",
            default => "unknown",
        };
    }
}