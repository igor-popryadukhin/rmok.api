<?php

namespace App\Classes;

use Psr\Log\LoggerInterface;

trait LoggerTrait
{
    private ?LoggerInterface $logger;

    #[\Symfony\Contracts\Service\Attribute\Required]
    public function setLogger(LoggerInterface $dbLogger)
    {
        $this->logger = $dbLogger;
    }

    public function logInfo(string $message, array $context = [])
    {
        if ($this->logger) {
            $this->logger->info($message, $context);
        }
    }
}
