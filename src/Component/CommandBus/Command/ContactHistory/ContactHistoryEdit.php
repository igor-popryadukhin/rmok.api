<?php

namespace App\Component\CommandBus\Command\ContactHistory;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http\NotFoundException;
use App\Message\CreateNewTask;
use App\Service\QueueStrategyCompute;
use DateTime;
use Doctrine\Common\Collections\Criteria;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Редактирует историю контакта.
 */
class ContactHistoryEdit extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface
{
    private MessageBusInterface $messageBus;

    public function __construct(
        MessageBusInterface $messageBus,
        QueueStrategyCompute $queueStrategyCompute
    ) {
        $this->messageBus = $messageBus;
        $this->queueStrategyCompute = $queueStrategyCompute;
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $contactHistory = $this->getRepository(Entity\ContactHistory::class)
            ->find($input->getParameter('history_id'));

        if (!$contactHistory instanceof Entity\ContactHistory) {
            throw new NotFoundException('Contact history not found.');
        }

        if ($input->hasParameter('status_id')) {
            $status = $this->getRepository(Entity\Status::class)
                ->find($input->getParameter('status_id'));

            if ($status instanceof Entity\Status) {
                $contactHistory->setStatus($status);
                $contactHistory->setStatusResult($status->getName());
            }
        }

        $contactHistory->setComment($input->getParameter('comment', $contactHistory->getComment()));
        $contactHistory->getContact()->setLastCallAt(new DateTime()); // Устанавливаю дату и время последнего звонка

        $this->getEntityManager()->persist($contactHistory);

        if ($contactHistory->getStatus() instanceof Entity\Status) {
            if (!$contactHistory->isExecutiveAction()) {
                // Асинхронное выполнение задач.
                foreach ($contactHistory->getStatus()->getActions() as $action) {
                    if ('create_task' == $action['type']) {
                        $data = $action['data'];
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
                 *
                 * @var Entity\ContactHistory $lastHistory
                 */
                $lastHistory = $contactHistory
                    ->getContact()
                    ->getHistory()
                    ->matching(Criteria::create()->orderBy(['id' => 'DESC']))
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
