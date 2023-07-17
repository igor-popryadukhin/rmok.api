<?php

use PHPAMI\Event\EventMessage;

interface EventListenerInterface
{
    public function handle(EventMessage $event): void;
}
