<?php

namespace App\MessageHandler;

use App\Entity\Notification;
use App\Entity\User;
use App\Message\SystemNotification;
use App\Service\SSEPublisherService;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

/**
 *
 */
class SystemNotificationHandler  implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;
    private SSEPublisherService $SSEPublisher;

    /**
     * @param \Doctrine\ORM\EntityManagerInterface $entityManager
     * @param \App\Service\SSEPublisherService     $SSEPublisher
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        SSEPublisherService $SSEPublisher
    )
    {
        $this->entityManager = $entityManager;
        $this->SSEPublisher = $SSEPublisher;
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
     * @param \App\Entity\User                $user
     * @param \App\Message\SystemNotification $message
     */
    private function sendNotification(User $user, SystemNotification $message)
    {
        $notification = new Notification($user, $message->getMessage());
        $notification->setUrl($message->getUrl());
        $notification->setPriority($message->getPriority());
        $notification->setLinkType($message->getLinkType());

        $this->entityManager->persist($notification);
        $this->entityManager->flush();

        if ($user->isOnline()) {
            $this->SSEPublisher->emitToTopic("system-notification", [], $user->getId());
        }
    }

    /**
     * Отсылает уведомление всем пользователям.
     *
     * @param \App\Message\SystemNotification $message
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
                $this->SSEPublisher->emit(
                    name: "system-notification",
                    uuid: $user->getUuid()
                );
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
