<?php

namespace Src\Component\CommandBus\Command\Notification;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\NotFoundException;
use Src\Repository\NotificationRepository;

/**
 * Закрывает системное уведомление.
 */
class NotificationClose extends AbstractCommand implements CommandBusHandleInterface
{


    /**
     * @param InputInterface                                   $input
     *
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     * @throws \Src\Exception\Http\NotFoundException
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