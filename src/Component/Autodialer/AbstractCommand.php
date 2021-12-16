<?php

namespace App\Component\Autodialer;

use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
abstract class AbstractCommand extends Command
{
    /**
     * @var \Psr\Log\LoggerInterface
     */
    private LoggerInterface $logger;

    /**
     * @param \Psr\Log\LoggerInterface $logger
     * @required
     * @return void
     */
    public function setLogger(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    /**
     * @return \Psr\Log\LoggerInterface
     */
    public function getLogger(): LoggerInterface
    {
        return $this->logger;
    }
}