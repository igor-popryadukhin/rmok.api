<?php

namespace App\Component\Messenger;

/**
 *
 */
interface MessengerInterface
{
    public function send(string $to, string $message): mixed;
}