<?php

namespace PHPAMI\Event;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class DialEndEvent extends EventMessage
{
    /**
     * @return string|null
     */
    public function getExten(): ?string
    {
        return (string)$this->getKey("Exten") ?? null;
    }

    /**
     * @return string|null
     */
    public function getDialStatus(): ?string
    {
        return $this->getKey("DialStatus");
    }
}