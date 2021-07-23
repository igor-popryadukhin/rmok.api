<?php

namespace Src\Component\CommandBus;

use Psr\Container\ContainerInterface;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

/**
 * CommandBus
 */
class CommandBus implements ServiceSubscriberInterface
{
    private ContainerInterface $locator;

    /**
     * @param ContainerInterface  $locator
     */
    public function __construct(ContainerInterface $locator)
    {
        $this->locator = $locator;
    }

    /**
     * @param string $id
     *
     * @return bool
     */
    public function has(string $id): bool
    {
        return $this->locator->has($id);
    }

    /**
     * @param string $id
     *
     * @return CommandBusHandler
     */
    public function get(string $id): CommandBusHandler
    {
        return new CommandBusHandler($this->locator->get($id));
    }

    /**
     * Зарегистрируй команды.
     *
     * @return string[]
     */
    public static function getSubscribedServices(): array
    {
        return [
            // Пользователи
            "UserEdit" => Command\User\UserEdit::class,
            // Проекты
            "ProjectCreate" => Command\Project\ProjectCreate::class,
            "ProjectEdit" => Command\Project\ProjectEdit::class,
            "ProjectDelete" => Command\Project\ProjectDelete::class,
            "ProjectAddMembers" => Command\Project\ProjectAddMembers::class,
            "ProjectGetMembers" => Command\Project\ProjectGetMembers::class,
            "ProjectDeleteMembers" => Command\Project\ProjectDeleteMembers::class,
            // Контакты
            "ContactCreate" => Command\Contact\ContactCreate::class,
            // Интеграции
            "ContactIntegrationAdd" => Command\Integration\ContactIntegrationAdd::class,
            "ContactIntegrationGet" => Command\Integration\ContactIntegrationGet::class
        ];
    }
}