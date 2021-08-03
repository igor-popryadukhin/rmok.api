<?php


namespace Src\Listeners;

use Exception;
use Src\Entity as Entity;
use Src\Service\SSEPublisher;

/**
 *
 * Class EntityTaskListener
 *
 * @package Src\Listeners
 */
class EntityTaskListener
{
    private SSEPublisher $SSEPublisher;

    /**
     * ContactHistoryListener constructor.
     *
     * @param SSEPublisher $SSEPublisher
     */
    public function __construct(SSEPublisher $SSEPublisher)
    {
        $this->SSEPublisher = $SSEPublisher;
    }

    public function postPersist(Entity\Task $task)
    {
        try {
            // Говорим подписчику, что появилась новая задача
            $this->SSEPublisher->publishEvent('tasks-changed', [], $task->getPerformer()->getId());
        } catch (Exception $exception) {
            // Не шумим
        }
    }

    public function postUpdate(Entity\Task $task)
    {
        try {
            // Говорим подписчику, что задачи изменились.
            $this->SSEPublisher->publishEvent('tasks-changed', [], $task->getPerformer()->getId());
        } catch (Exception $exception) {
            // Не шумим
        }
    }
}