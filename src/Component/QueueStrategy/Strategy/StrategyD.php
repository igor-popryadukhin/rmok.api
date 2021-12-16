<?php

namespace App\Component\QueueStrategy\Strategy;

use Doctrine\Common\Collections\Criteria;
use App\Component\QueueStrategy\StrategyInterface;
use App\Entity as Entity;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class StrategyD implements StrategyInterface
{
    private bool $semaphore = true;
    private $weight;
    private ?string $color;
    private ?Entity\ContactsQueue $queue = null;


    /**
     * @param array $options
     */
    public function __construct(array $options = [])
    {
        $this->weight = $options["weight"] ?? 0;
        $this->color = $options["color"] ?? null;
    }

    /**
     * @param $data
     *
     * @return bool
     */
    public function support($data): bool
    {
        if ($data instanceof Entity\Contact && $data->getProject() instanceof Entity\Project) {
            return $data->getProject()->getName() == "Халва - активации";
        }

        return false;
    }

    /**
     * @return null
     */
    public function getResult()
    {
        return $this->queue;
    }

    /**
     * Звоним статус "Обещает забрать", эту группу контактов нужно поделить на две равные части.,
     * если недозвонились, то будет статус Общалка (Текущий недозвон)
     *
     * @param \App\Entity\Contact $data
     *
     */
    public function doAlgorithm($data): bool
    {
        $this->queue = $data->getQueue() ?? new Entity\ContactsQueue($data);

        $contactHistory = $data->getHistory()->last();

        if ($contactHistory instanceof Entity\ContactHistory) {
            if ($contactHistory->getStatus() instanceof Entity\Status) {
                $statuses = [
                    "Обещает забрать"
                ];
                if (in_array($contactHistory->getStatus()->getName(), $statuses)) {

                    $this->queue->setWeight($this->weight);
                    $this->queue->setColor($this->color);
                    $this->queue->setIcon(null);
                    $this->queue->setVisibleAfter(null);
                    $this->queue->setInnerPriority($data->getCreatedAt()->getTimestamp());

                    $task = $this->getPendingTask($data);
                    if ($task instanceof Entity\Task) {
                        // Скрыть контакт до определённого времени.
                        $this->queue->setVisibleAfter($task->getPlannedFor());
                        $this->queue->setIcon("mdi-clock-outline");
                    }

                    if ($this->semaphore) {
                        $this->semaphore = false;
                        $this->queue->setWeight(9);
                    } else {
                        $this->semaphore = true;
                        $this->queue->setWeight(7);
                    }

                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param \App\Entity\Contact $contact
     *
     * @return \App\Entity\Task|null|bool
     */
    private function getPendingTask(Entity\Contact $contact)
    {
        $criteria = Criteria::create();
        $criteria
            // Открытые задачи
            ->andWhere(Criteria::expr()->eq("state", "pending"))
            ->orderBy([
                "planned_for" => "ASC" // Самая ближайшая задача.
            ]);

        try {
            return $contact->getTasks()->matching($criteria)->first();
        } finally {
            unset($criteria);
        }
    }
}