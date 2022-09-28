<?php

namespace App\Component\Autodialer;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Exception;
use Psr\Log\LoggerInterface;
use SDC\DaemonCommand;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
abstract class AbstractDaemonCommand extends DaemonCommand
{
    public ManagerRegistry $managerRegistry;
    private ?LoggerInterface $logger = null;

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
     * @return void
     */
    public function pingConnection(EntityManagerInterface $entityManager)
    {
        $connection = $entityManager->getConnection();

        try {
            $connection->executeQuery($connection->getDatabasePlatform()->getDummySelectSQL());
        } catch (Exception $e) {
            $this->getLogger()->error($e->getMessage());
            $connection->close();
            $connection->connect();
        }

        if (!$connection->isConnected()) {
            $this->getLogger()->warning('Reset entity manager');
            $this->managerRegistry->resetManager('default');
        }
    }

    #[\Symfony\Contracts\Service\Attribute\Required]
    public function setManagerRegistry(ManagerRegistry $managerRegistry): void
    {
        $this->managerRegistry = $managerRegistry;
    }

    public function getLogger(): ?LoggerInterface
    {
        return $this->logger;
    }

    #[\Symfony\Contracts\Service\Attribute\Required]
    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }
}
