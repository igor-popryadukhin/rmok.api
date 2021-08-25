<?php

namespace Src\Component\CommandBus\Command\ContactHistory;

use DateTime;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\NotFoundException;
use Src\Message\CreateNewTask;
use Src\Message\SSENotification;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Редактирует историю контакта.
 */
class ContactHistoryEdit extends AbstractCommand implements CommandBusHandleInterface
{
    private MessageBusInterface $messageBus;

    /**
     * @param MessageBusInterface $messageBus
     */
    public function __construct(MessageBusInterface $messageBus)
    {
        $this->messageBus = $messageBus;
    }

    /**
     * @param InputInterface $input
     *
     * @return \Symfony\Component\HttpFoundation\JsonResponse
     * @throws NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $contactHistory = $this->getRepository(Entity\ContactHistory::class)
            ->find($input->getParameter("history_id"));

        if (!$contactHistory instanceof Entity\ContactHistory) {
            throw new NotFoundException("Contact history not found.");
        }

        if ($input->hasParameter("status_id")) {
            $status = $this->getRepository(Entity\Status::class)
                ->find($input->getParameter("status_id"));

            if ($status instanceof Entity\Status) {
                $contactHistory->setStatus($status);
                $contactHistory->setStatusResult($status->getName());
                $contactHistory->setStatusColor($status->getGroup()->getColor());
            }
        }

        $contactHistory->setComment($input->getParameter("comment", $contactHistory->getComment()));
        $contactHistory->getContact()->setLastCallAt(new DateTime()); // Устанавливаю дату и время последнего звонка

        $this->getEntityManager()->persist($contactHistory);

        if ($contactHistory->getStatus() instanceof Entity\Status) {
            if (!$contactHistory->isExecutiveAction()) {
                // Асинхронное выполнение задач.
                foreach ($contactHistory->getStatus()->getActions() as $action) {
                    if ($action["type"] == "create_task") {
                        $data = $action["data"];
                        // Создание задачи (Асинхронно)
                        $this->messageBus
                            ->dispatch(new CreateNewTask(
                                $contactHistory->getContact()->getId(),
                                $data,
                                $this->getUser()->getId()
                            ))->getMessage();
                    }
                }

                // Действие выполнено, повторять не нужно.
                $contactHistory->setExecutiveAction(true);
            }

            // Устанавливаю контакту актуальный статус.
            $contactHistory
                ->getContact()
                ->setLastStatus($contactHistory->getStatus());
        }

        $this->getEntityManager()->flush();

        // Уведомляем клиент об изменении данных.
        $this->messageBus->dispatch(new SSENotification("contact-history-changed", [], $contactHistory->getOwner()->getId()));

        return $this->json([
            "id" => $contactHistory->getId()
        ], Response::HTTP_CREATED);
    }
}