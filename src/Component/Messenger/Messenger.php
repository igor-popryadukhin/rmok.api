<?php

namespace App\Component\Messenger;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class Messenger implements MessengerInterface
{
    public function __construct(
        private MessengerInterface $adapter
    )
    {
    }

    public function send(string $to, string $message): mixed
    {
       return $this->adapter->send($to, $message);
    }
}