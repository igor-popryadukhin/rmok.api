<?php

namespace PHPAMI\Event;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class DialEndEvent extends EventMessage
{
    public function getExten(): ?string
    {
        return (string) $this->getKey('Exten') ?? null;
    }

    public function getDialStatus(): ?string
    {
        return $this->getKey('DialStatus');
    }
}
