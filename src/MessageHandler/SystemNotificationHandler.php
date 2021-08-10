<?php

namespace Src\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Src\Entity\Notification;
use Src\Entity\User;
use Src\Message\SystemNotification;
use Src\Service\SSEPublisher;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

/**
 *
 */
class SystemNotificationHandler  implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;
    private SSEPublisher $SSEPublisher;

    /**
     * @param EntityManagerInterface $entityManager
     * @param SSEPublisher           $SSEPublisher
     */
    public function __construct(EntityManagerInterface $entityManager, SSEPublisher $SSEPublisher)
    {
        $this->entityManager = $entityManager;
        $this->SSEPublisher = $SSEPublisher;
    }

    /**
     * @throws Exception
     */
    public function __invoke(SystemNotification $message)
    {
        $user = $this->entityManager->getRepository(User::class)->find($message->getUserId());

        if (!$user instanceof User) {
            throw new Exception("User unavailable.");
        }

        $notification = new Notification($user, $message->getMessage());
        $notification->setUrl($message->getUrl());
        $notification->setPriority($message->getPriority());

        $this->entityManager->persist($notification);
        $this->entityManager->flush();

        $this->SSEPublisher->publishEvent("system-notification", [], $user->getId());
    }
}