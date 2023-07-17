<?php

namespace App\Component\Autodialer;

use App\Component\Autodialer\Message\AMIOriginateEvent;
use App\Entity;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
abstract class AbstractOriginateHandler implements OriginateHandlerInterface
{
    private ?OriginateHandlerInterface $nextHandler = null;

    /**
     * @param \App\Component\Autodialer\OriginateHandlerInterface $handler
     *
     * @return \App\Component\Autodialer\OriginateHandlerInterface
     */
    public function setNext(OriginateHandlerInterface $handler): OriginateHandlerInterface
    {
        $this->nextHandler = $handler;

        return $handler;
    }

    /**
     * @param \App\Entity\AutodialerCall                     $call
     * @param \App\Entity\AutodialerCallResultProcessingRule $settings
     */
    public function handle(
        Entity\AutodialerCall $call,
        Entity\AutodialerCallResultProcessingRule $settings,
        AMIOriginateEvent $message,
    ): void {
        if ($this->nextHandler) {
            $this->nextHandler->handle($call, $settings, $message);
        }
    }
}
