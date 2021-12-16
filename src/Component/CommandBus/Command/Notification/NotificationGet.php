<?php

namespace App\Component\CommandBus\Command\Notification;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Repository\NotificationRepository;

/**
 * Возвращает список оповещений текущего пользователя.
 */
class NotificationGet extends AbstractCommand implements CommandBusHandleInterface
{


    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var NotificationRepository $notificationRepository */
        $notificationRepository = $this->getRepository(Entity\Notification::class);

        $notifications = $notificationRepository
            ->findBy(
                [
                    "owner" => $this->getUser()->getId()
                ],
                null,
                $input->getParameter("count", 50),
                $input->getParameter("offset", 0));

        $notificationsNormalized = $this->normalizer->normalize($notifications);

        $output->write([
            "meta" => [
                "count" => $notificationRepository->count([
                    "owner" => $this->getUser()->getId()
                ])
            ],

            "data" => $notificationsNormalized
        ]);
    }
}