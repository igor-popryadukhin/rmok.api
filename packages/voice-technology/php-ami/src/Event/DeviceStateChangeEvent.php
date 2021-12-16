<?php

namespace PHPAMI\Event;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class DeviceStateChangeEvent extends EventMessage
{
    /**
     * Наименование устройства.
     *
     * @return string|null
     */
    public function getDevice(): ?string
    {
        return (string)$this->getKey("Device");
    }

    /**
     * Состояние устройства.
     *
     * @return string|null
     */
    public function getState(): ?string
    {
        return (string)$this->getKey("State");
    }
}