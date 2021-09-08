<?php

namespace Src\Component\CommandBus\Command\Notification;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Repository\NotificationRepository;

/**
 * Возвращает список оповещений текущего пользователя.
 */
class NotificationGet extends AbstractCommand implements CommandBusHandleInterface
{


    /**
     * @param InputInterface                                   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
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