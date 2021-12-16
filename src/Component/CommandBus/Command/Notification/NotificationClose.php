<?php

namespace App\Component\CommandBus\Command\Notification;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http\NotFoundException;
use App\Repository\NotificationRepository;

/**
 * Закрывает системное уведомление.
 */
class NotificationClose extends AbstractCommand implements CommandBusHandleInterface
{


    /**
     * @param InputInterface                                   $input
     *
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var NotificationRepository $notificationRepository */
        $notificationRepository = $this->getRepository(Entity\Notification::class);

        $notification = $notificationRepository->find($input->getParameter("id"));

        if (!$notification instanceof Entity\Notification) {
            throw new NotFoundException("Notification not found");
        }

        $notification->setAlready(true);
        $this->getEntityManager()->flush();
    }
}