<?php


namespace App\EventListener;

use App\Entity as Entity;
use App\Message\ContactComputeQueue;
use App\Service\SSEPublisherService;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;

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
    public function __construct(
        private SSEPublisherService $SSEPublisherService,
        private MessageBusInterface $messageBus
    )
    {
    }

    /**
     * @param \App\Entity\Task $task
     */
    public function postPersist(Entity\Task $task)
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

        // После создания задачи, вычисляю параметры очереди.
        $this->computeQueue($task);
    }

    /**
     * @param \App\Entity\Task $task
     */
    public function postUpdate(Entity\Task $task)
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

        // После изменения задачи, запустить механизм вычисления позиции в очереди.
        $this->computeQueue($task);
    }

    /**
     * Запускает механизм вычисления параметров очереди.
     *
     * @param \App\Entity\Task $task
     *
     * @return void
     */
    private function computeQueue(Entity\Task $task)
    {
        if ($task->getOwner()->getProject() instanceof Entity\Project and $task->getContact() instanceof Entity\Contact) {
            $message = new ContactComputeQueue($task->getOwner()->getId());
            $message->setContactIds([$task->getContact()->getId()]);

            $this->messageBus->dispatch($message, [
                new DelayStamp(5000),
            ]);
        }
    }

    /**
     * Ставит в очередь на отправку уведомлений.
     *
     * @param int $userId
     *
     * @return void
     */
    private function sendSSE(int $userId)
    {
        $this->SSEPublisherService->emit("tasks-changed", [], $userId, true);
    }
}