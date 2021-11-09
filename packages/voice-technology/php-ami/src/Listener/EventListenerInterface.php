<?php

use PHPAMI\Event\EventMessage;

/**
 *
 */
interface EventListenerInterface
{
    /**
     * @param \PHPAMI\Event\EventMessage $event
     */
    public function handle(EventMessage $event): void;
}