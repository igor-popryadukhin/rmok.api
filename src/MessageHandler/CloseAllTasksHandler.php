<?php

namespace Src\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Src\DBAL\TaskStateType;
use Src\Entity as Entity;
use Src\Message\CloseAllTasks;
use Src\Message\SSENotification;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Закроет все открытые задачи контакта.
 */
class CloseAllTasksHandler  implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;
    private MessageBusInterface $messageBus;

    /**
     * @param EntityManagerInterface $entityManager
     * @param MessageBusInterface    $messageBus
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        MessageBusInterface $messageBus
    )
    {
        $this->entityManager = $entityManager;
        $this->messageBus = $messageBus;
    }

    /**
     * @throws Exception
     */
    public function __invoke(CloseAllTasks $message)
    {
        // Закроет все открытые задачи контакта.
        $this->entityManager
            ->createQueryBuilder()
            ->update(Entity\Task::class, "t")
            ->set("t.state", TaskStateType::convert("done"))
            ->andWhere("t.contact = :contact_id")
            ->andWhere("t.state = :state")
            ->getQuery()
            ->execute([
                "contact_id" => $message->getContactId(),
                "state" => TaskStateType::convert("pending")
            ]);

        $contact = $this->entityManager->getRepository(Entity\Contact::class)->find($message->getContactId());

        if ($contact instanceof Entity\Contact) {
            if ($contact->getOwner()->isOnline()) {
                $this->messageBus->dispatch(new SSENotification("tasks-changed", [], $contact->getOwner()->getId()));
            }
        }
    }
}