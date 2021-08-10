<?php

namespace Src\Component\CommandBus\Command\Notification;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\NotFoundException;
use Src\Repository\NotificationRepository;
use Symfony\Component\HttpFoundation\Response;

/**
 *
 */
class NotificationClose extends AbstractCommand implements CommandBusHandleInterface
{


    /**
     * @param InputInterface $input
     *
     * @return Response
     * @throws NotFoundException
     */
    public function handle(InputInterface $input): Response
    {
        /** @var NotificationRepository $notificationRepository */
        $notificationRepository = $this->getRepository(Entity\Notification::class);

        $notification = $notificationRepository->find($input->getParameter("id"));

        if (!$notification instanceof Entity\Notification) {
            throw new NotFoundException("Notification not found");
        }

        $notification->setAlready(true);
        $this->getEntityManager()->flush();

        return new Response();
    }
}