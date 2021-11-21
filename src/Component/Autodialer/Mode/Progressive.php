<?php

namespace Src\Component\Autodialer\Mode;

use Exception;
use PHPAMI\Client\PHPAMIClient;
use Src\Component\Autodialer\AutodialerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class Progressive implements AutodialerInterface
{
    private ?PHPAMIClient $amiClient;
    private $SSENotification;


    /**
     * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
     *
     * @throws \Exception
     */
    public function __construct(
        private ContainerInterface $container
    )
    {
        if (!$container->has("doctrine")) {
            throw new Exception("Required doctrine! composer require symfony/orm-pack");
        }

        if (!$container->has("amiClient")) {
            throw new Exception("Required AMI Client!");
        }

        $this->SSENotification = $container->get("SSENotification");
        $this->amiClient = $container->get("amiClient");
    }

    /**
     * @param mixed $data
     *
     * @return void
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function execute(mixed $data): void
    {

    }
}