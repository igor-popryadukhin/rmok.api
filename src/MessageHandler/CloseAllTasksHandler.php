<?php

namespace App\MessageHandler;

use App\DBAL\TaskStateType;
use App\Entity as Entity;
use App\Message\CloseAllTasks;
use App\Service\SSEPublisherService;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

/**
 * Закроет все открытые задачи контакта.
 */
class CloseAllTasksHandler implements MessageHandlerInterface
{
    /**
     * @param EntityManagerInterface           $entityManager
     * @param \App\Service\SSEPublisherService $SSEPublisherService
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private SSEPublisherService    $SSEPublisherService
    )
    {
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
            ->set("t.state", TaskStateType::convertToDBValue("done"))
            ->andWhere("t.contact = :contact_id")
            ->andWhere("t.state = :state")
            ->getQuery()
            ->execute([
                "contact_id" => $message->getContactId(),
                "state" => TaskStateType::convertToDBValue("pending")
            ]);

        $contact = $this->entityManager->getRepository(Entity\Contact::class)->find($message->getContactId());

        if ($contact instanceof Entity\Contact) {
            if ($contact->getOwner()->isOnline()) {
                $this->SSEPublisherService->emit("tasks-changed", [], $contact->getOwner()->getId());
            }
        }
    }
}