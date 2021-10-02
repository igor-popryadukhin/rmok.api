<?php


namespace Src\EventListener;

use Src\Entity as Entity;
use Src\Message\ComputeQueue;
use Src\Message\SSENotification;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;

/**
 *
 * Class EntityTaskListener
 *
 * @package Src\Listeners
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
            $this->messageBus->dispatch(new SSENotification("tasks-changed", [], $ownerId));
        }

        if ($ownerId !== $authorId) {
            if ($task->getAuthor()->isOnline()) {
                $this->messageBus->dispatch(new SSENotification("tasks-changed", [], $authorId));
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
            $this->messageBus->dispatch(new SSENotification("tasks-changed", [], $ownerId));
        }

        if ($ownerId !== $authorId) {
            if ($task->getAuthor()->isOnline()) {
                $this->messageBus->dispatch(new SSENotification("tasks-changed", [], $authorId));
            }
        }

        // После изменения параметров задачи, вычисляю параметры очереди.
        $this->computeQueue($task);
    }

    /**
     * @param \Src\Entity\Task $task
     *
     * @return void
     */
    private function computeQueue(Entity\Task $task)
    {
        if ($task->getOwner()->getProject() instanceof Entity\Project) {
            $this->messageBus->dispatch(new ComputeQueue($task->getOwner()->getId()), [
                new DelayStamp(5000),
            ]);
        }
    }
}