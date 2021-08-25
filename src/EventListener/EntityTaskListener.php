<?php


namespace Src\EventListener;

use Src\Entity as Entity;
use Src\Message\SSENotification;
use Symfony\Component\Messenger\MessageBusInterface;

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
    }
}