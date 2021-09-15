<?php

namespace Src\Component\CommandBus\Command\ContactHistory;

use DateTime;
use Doctrine\Common\Collections\Criteria;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\NotFoundException;
use Src\Message\CreateNewTask;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Редактирует историю контакта.
 */
class ContactHistoryEdit extends AbstractCommand implements CommandBusHandleInterface
{
    private MessageBusInterface $messageBus;

    /**
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     */
    public function __construct(MessageBusInterface $messageBus)
    {
        $this->messageBus = $messageBus;
    }

    /**
     * @param InputInterface                                   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \Src\Exception\Http\NotFoundException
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

            if ($contactHistory->getContact() instanceof Entity\Contact) {
                /**
                 * Данный механизм позволяет устанавливать последний статус контакту
                 * при любом изменении.
                 *
                 * Последний установленный статус.
                 * @var Entity\ContactHistory $lastHistory
                 */
                $lastHistory = $contactHistory
                    ->getContact()
                    ->getHistory()
                    ->matching(Criteria::create()->orderBy(["id" => "DESC"]))
                    ->first();

                // Установить последний статус контакту.
                $contactHistory
                    ->getContact()
                    ->setLastStatus($lastHistory->getStatus());
            }
        }

        $this->getEntityManager()->flush();
    }
}