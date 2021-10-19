<?php

namespace Src\Component\Autodialer;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Exception;
use Src\Component\Daemonizable\DaemonCommand;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
abstract class AbstractCommand extends DaemonCommand
{
    /**
     * @var \Doctrine\Persistence\ManagerRegistry
     */
    public ManagerRegistry $managerRegistry;

    /**
     * @param string|null $name
     */
    public function __construct(string $name = null)
    {
        parent::__construct($name);
    }

    /**
     * Осуществляет проверку подключения к базе данных.
     * Если соединение было завершено, данные метод восстанавливает подключение пересоздав экземпляр менеджера сущностей.
     *
     * ВАЖНО!
     * =======================================================================================
     * Имейте в виду, что вы получите совершенно новый диспетчер объектов,
     * так как существующий больше не используется. Это означает, что любой другой объект,
     * зависящий от этого диспетчера объектов, будет содержать устаревшую ссылку.
     * Вместо этого вы можете внедрить реестр, чтобы избежать этой проблемы.
     *
     * @param \Doctrine\ORM\EntityManagerInterface $entityManager
     *
     * @return void
     */
    public function pingConnection(EntityManagerInterface $entityManager)
    {
        $connection = $entityManager->getConnection();

        try {
            $connection->executeQuery($connection->getDatabasePlatform()->getDummySelectSQL());
        } catch (Exception $e) {
            $connection->close();
            $connection->connect();
        }

        if (!$entityManager->isOpen()) {
            $this->managerRegistry->resetManager("default");
        }
    }

    /**
     * @required
     * @param \Doctrine\Persistence\ManagerRegistry $managerRegistry
     */
    public function setManagerRegistry(ManagerRegistry $managerRegistry): void
    {
        $this->managerRegistry = $managerRegistry;
    }
}