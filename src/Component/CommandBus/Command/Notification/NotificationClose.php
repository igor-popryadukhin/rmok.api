<?php

namespace App\Component\CommandBus\Command\Notification;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http\NotFoundException;
use App\Repository\NotificationRepository;

/**
 * Закрывает системное уведомление.
 */
class NotificationClose extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface
{
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        /** @var NotificationRepository $notificationRepository */
        $notificationRepository = $this->getRepository(Entity\Notification::class);

        $notification = $notificationRepository->find($input->getParameter('id'));

        if (!$notification instanceof Entity\Notification) {
            throw new NotFoundException('Notification not found');
        }

        $notification->setAlready(true);
        $this->getEntityManager()->flush();
    }
}
