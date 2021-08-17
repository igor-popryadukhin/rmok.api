<?php

namespace Src\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Src\Entity\Notification;
use Src\Entity\User;
use Src\Message\SSENotification;
use Src\Message\SystemNotification;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 *
 */
class SystemNotificationHandler  implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;
    private MessageBusInterface $messageBus;

    /**
     * @param EntityManagerInterface $entityManager
     * @param MessageBusInterface    $messageBus
     */
    public function __construct(EntityManagerInterface $entityManager, MessageBusInterface $messageBus)
    {
        $this->entityManager = $entityManager;
        $this->messageBus = $messageBus;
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

        $this->messageBus->dispatch(new SSENotification("system-notification", [], $user->getId()));
    }
}