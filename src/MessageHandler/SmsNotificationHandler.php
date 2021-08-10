<?php

namespace Src\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use Src\Message\SmsNotification;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

/**
 *
 */
class SmsNotificationHandler  implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;

    /**
     * @param EntityManagerInterface $entityManager
     */
    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public function __invoke(SmsNotification $message)
    {
        sleep(5); // TODO: Здесь тяжелая работа
    }
}