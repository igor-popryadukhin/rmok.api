<?php

namespace Src\Component\Autodialer\Mode;

use Exception;
use Src\Component\Autodialer\AutodialerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class Progressive implements AutodialerInterface
{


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
    }

    /**
     * @param mixed $data
     *
     * @return void
     */
    public function execute(mixed $data): void
    {
        // TODO: Algorithm
    }
}