<?php

namespace Src\Component\Autodialer\Mode;

use Src\Component\Autodialer\AbstractMode;
use Src\Component\Autodialer\AutodialerInterface;
use Src\Entity\AutodialerParams;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class Progressive extends AbstractMode implements AutodialerInterface
{
    /**
     * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
     *
     * @throws \Exception
     */
    public function __construct(private ContainerInterface $container)
    {
        parent::__construct($container);
    }

    /**
     * @param \Src\Entity\AutodialerParams $params
     *
     * @return void
     */
    public function execute(AutodialerParams $params): void
    {

    }
}