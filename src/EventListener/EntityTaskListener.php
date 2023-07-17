<?php

namespace App\EventListener;

use App\Entity\Task;
use App\Service\SSEPublisherService;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class EntityTaskListener
{
    /**
     * EntityTaskListener constructor.
     */
    public function __construct(private SSEPublisherService $SSEPublisherService)
    {
    }

    public function postPersist(Task $task): void
    {
        if ($task->getOwner()->isOnline()) {
            $this->sendSSE($task->getOwner()->getUuid()->toString());
        }

        if ($task->getOwner()->getUuid()->toString() !== $task->getAuthor()->getUuid()->toString()) {
            if ($task->getAuthor()->isOnline()) {
                $this->sendSSE($task->getAuthor()->getUuid()->toString());
            }
        }
    }

    public function postUpdate(Task $task): void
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
     */
    private function sendSSE(string $uuid): void
    {
        $this->SSEPublisherService->emit(
            name: 'tasks:changed',
            uuid: $uuid,
            async: true
        );
    }
}
