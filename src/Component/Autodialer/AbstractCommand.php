<?php

namespace App\Component\Autodialer;

use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
abstract class AbstractCommand extends Command
{
    private LoggerInterface $logger;

    /**
     * @return void
     */
    #[\Symfony\Contracts\Service\Attribute\Required]
    public function setLogger(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function getLogger(): LoggerInterface
    {
        return $this->logger;
    }
}
