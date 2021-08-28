<?php

namespace Src\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Src\Entity\Notification;
use Src\Entity\User;
use Src\Message\SSENotification;
use Src\Message\SystemNotification;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DispatchAfterCurrentBusStamp;

/**
 *
 */
class SystemNotificationHandler  implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;
    private MessageBusInterface $messageBus;

    /**
     * @param \Doctrine\ORM\EntityManagerInterface $entityManager
     * @param MessageBusInterface                  $messageBus
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        MessageBusInterface $messageBus
    )
    {
        $this->entityManager = $entityManager;
        $this->messageBus = $messageBus;
    }

    /**
     * @throws Exception
     */
    public function __invoke(SystemNotification $message)
    {
        if ($message->getUserId() > 0) {
            $user = $this->entityManager->getRepository(User::class)->find($message->getUserId());
            if ($user instanceof User) {
                // Послать уведомление для одного пользователя.
                $this->sendNotification($user, $message);
            }
        } else {
            // Послать уведомление всем пользователям.
            $this->sendNotificationsToEveryone($message);
        }

    }

    /**
     * @param \Src\Entity\User                $user
     * @param \Src\Message\SystemNotification $message
     */
    private function sendNotification(User $user, SystemNotification $message)
    {
        $notification = new Notification($user, $message->getMessage());
        $notification->setUrl($message->getUrl());
        $notification->setPriority($message->getPriority());
        $notification->setLinkType($message->getLinkType());

        $this->entityManager->persist($notification);
        $this->entityManager->flush();

        $event = new SSENotification("system-notification", [], $user->getId());
        $this->messageBus->dispatch(
            (new Envelope($event))->with(new DispatchAfterCurrentBusStamp())
        );
    }

    /**
     * Отсылает уведомление всем пользователям.
     *
     * @param \Src\Message\SystemNotification $message
     */
    private function sendNotificationsToEveryone(SystemNotification $message)
    {
        $userIterator = $this->getUserIterator();

        $batchSize = 20;
        $i = 1;
        $collector = [];
        while ($userIterator->valid()) {
            /** @var User $user */
            $user = $userIterator->current();

            $collector[] = $user;

            $notification = new Notification($user, $message->getMessage());
            $notification->setUrl($message->getUrl());
            $notification->setPriority($message->getPriority());
            $notification->setLinkType($message->getLinkType());

            $collector[] = $notification;

            $this->entityManager->persist($notification);

            if ($user->isOnline()) {
                // Информируем браузер.
                $this->messageBus->dispatch(new SSENotification("system-notification", [], $user->getId()));
            }

            if ((++$i % $batchSize) === 0) {
                $this->entityManager->flush();
                $this->entityManager->clear();
                foreach ($collector as $key => $item) {
                    unset($collector[$key]);
                }
            }

            $userIterator->next();
        }

        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    /**
     * @return iterable
     */
    private function getUserIterator(): iterable
    {
        return $this->entityManager->createQueryBuilder()
            ->select("u")
            ->from(User::class, "u")
            ->getQuery()
            ->toIterable();
    }
}
