<?php


namespace App\EventListener;

use App\Entity as Entity;
use App\Service\SSEPublisherService;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class EntityTaskListener
{
    /**
     * EntityTaskListener constructor.
     *
     * @param \App\Service\SSEPublisherService $SSEPublisherService
     */
    public function __construct(private SSEPublisherService $SSEPublisherService)
    {
    }

    /**
     * @param \App\Entity\Task $task
     */
    public function postPersist(Entity\Task $task): void
    {
        if ($task->getOwner()->isOnline()) {
            $this->sendSSE($task->getOwner()->getUuid());
        }

        if ($task->getOwner()->getUuid() !== $task->getAuthor()->getUuid()) {
            if ($task->getAuthor()->isOnline()) {
                $this->sendSSE($task->getAuthor()->getUuid());
            }
        }
    }

    /**
     * @param \App\Entity\Task $task
     */
    public function postUpdate(Entity\Task $task): void
    {
        $ownerId = $task->getOwner()->getId();
        $authorId = $task->getAuthor()->getId();

        if ($task->getOwner()->isOnline()) {
            $this->sendSSE($authorId);
        }

        if ($ownerId !== $authorId) {
            if ($task->getAuthor()->isOnline()) {
                $this->sendSSE($authorId);
            }
        }
    }

    /**
     * Ставит в очередь на отправку уведомлений.
     *
     * @param string $uuid
     *
     * @return void
     */
    private function sendSSE(string $uuid): void
    {
        $this->SSEPublisherService->emit(
            name: "tasks:changed",
            uuid: $uuid,
            async: true
        );
    }
}