<?php

namespace App\Worker;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Exception;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use SDC\DaemonCommand;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
abstract class AbstractWorker extends DaemonCommand
{
    /**
     * @var \Doctrine\Persistence\ManagerRegistry
     */
    public ManagerRegistry $managerRegistry;
    private ?LoggerInterface $logger = null;

    /**
     */
    public function __construct()
    {
        parent::__construct();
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
            $this->getLogger()->debug("Ping connection to database...");
            $connection->executeQuery($connection->getDatabasePlatform()->getDummySelectSQL());
        } catch (Exception $e) {
            $this->getLogger()->error($e->getMessage());
            $connection->close();
            $connection->connect();
        }

        if (!$connection->isConnected()) {
            $this->getLogger()->debug("Reset entity manager");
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

    /**
     * @return \Psr\Log\LoggerInterface|null
     */
    public function getLogger(): ?LoggerInterface
    {
        return $this->logger ?? new NullLogger();
    }

    /**
     * @param \Psr\Log\LoggerInterface $logger
     * @required
     */
    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }
}