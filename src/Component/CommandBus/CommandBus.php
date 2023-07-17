<?php

namespace App\Component\CommandBus;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

/**
 * CommandBus.
 */
class CommandBus implements ServiceSubscriberInterface
{
    private static $services = [];
    private ContainerInterface $container;

    public function has(string $id): bool
    {
        return $this->container->has($id);
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function get(string $id): CommandBusHandler
    {
        return new CommandBusHandler($this->container->get($id));
    }

    #[Required]
    public function setContainer(ContainerInterface $container)
    {
        $this->container = $container;
    }

    /**
     * Зарегистрируй команды.
     *
     * @return string[]
     */
    public static function getSubscribedServices(): array
    {
        foreach (get_declared_classes() as $className) {
            if (in_array(CommandBusHandleInterface::class, class_implements($className))) {
                $names = explode('\\', $className);
                self::$services[$names[array_key_last($names)]] = $className;
            }
        }

        return self::$services;
    }
}
