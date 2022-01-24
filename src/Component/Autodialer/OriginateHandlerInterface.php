<?php

namespace App\Component\Autodialer;

use App\Component\Autodialer\Message\AMIOriginateEvent;
use App\Entity as Entity;

/**
 *
 */
interface OriginateHandlerInterface
{
    public function setNext(OriginateHandlerInterface $handler): OriginateHandlerInterface;

    public function handle(
        Entity\AutodialerCall                     $call,
        Entity\AutodialerCallResultProcessingRule $settings,
        AMIOriginateEvent                         $message,
    ): void;
}