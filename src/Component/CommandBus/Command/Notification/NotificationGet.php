<?php

namespace App\Component\CommandBus\Command\Notification;

use App\Component\CommandBus;
use App\Entity;
use App\Repository\NotificationRepository;

/**
 * Возвращает список оповещений текущего пользователя.
 */
class NotificationGet extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface
{
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        /** @var NotificationRepository $notificationRepository */
        $notificationRepository = $this->getRepository(Entity\Notification::class);

        $notifications = $notificationRepository
            ->findBy(
                [
                    'owner' => $this->getUser()->getId(),
                ],
                null,
                $input->getParameter('count', 50),
                $input->getParameter('offset', 0)
            );

        $notificationsNormalized = $this->normalizer->normalize($notifications);

        $output->write([
            'meta' => [
                'count' => $notificationRepository->count([
                    'owner' => $this->getUser()->getId(),
                ]),
            ],

            'data' => $notificationsNormalized,
        ]);
    }
}
