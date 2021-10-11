<?php


namespace Src\EventListener;

use Src\Entity as Entity;
use Src\Message\ContactComputeQueue;
use Src\Message\SSENotification;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class EntityTaskListener
{
    private MessageBusInterface $messageBus;

    /**
     * EntityTaskListener constructor.
     *
     * @param MessageBusInterface $messageBus
     */
    public function __construct(MessageBusInterface $messageBus)
    {
        $this->messageBus = $messageBus;
    }

    /**
     * @param \Src\Entity\Task $task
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
     * @param \Src\Entity\Task $task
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
     * @param \Src\Entity\Task $task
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
        $this->messageBus->dispatch(new SSENotification("tasks-changed", [], $userId), [
            new DelayStamp(2000),
        ]);
    }
}