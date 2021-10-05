<?php

namespace Src\Component\QueueStrategy\Strategy;

use Doctrine\Common\Collections\Criteria;
use Src\Component\QueueStrategy\StrategyInterface;
use Src\Entity as Entity;

class StrategyD implements StrategyInterface
{
    private $weight;
    private ?string $color;
    private ?Entity\ContactsQueue $queue = null;

    /**
     * @param null $weight
     */
    public function __construct($weight = null, ?string $color = null)
    {
        $this->weight = $weight;
        $this->color = $color;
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
     * @param \Src\Entity\Contact $data
     *
     */
    public function doAlgorithm($data): bool
    {
        $this->queue = $data->getQueue() ?? (new Entity\ContactsQueue($data));
        $this->queue->setWeight($this->weight);
        $this->queue->setColor($this->color);
        $this->queue->setIcon(null);
        $this->queue->setVisibleAfter(null);

        $contactHistory = $data->getHistory()->last();

        if ($contactHistory instanceof Entity\ContactHistory) {
            if ($contactHistory->getStatus() instanceof Entity\Status) {
                $statuses = [
                    "Обещает забрать"
                ];
                if (in_array($contactHistory->getStatus()->getName(), $statuses)) {

                    $task = $this->getPendingTask($data);
                    if ($task instanceof Entity\Task) {
                        // Скрыть контакт до определённого времени.
                        $this->queue->setVisibleAfter($task->getPlannedFor());
                        $this->queue->setIcon("mdi-fire");
                    }

                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param \Src\Entity\Contact $contact
     *
     * @return \Src\Entity\Task|null|bool
     */
    private function getPendingTask(Entity\Contact $contact)
    {
        $criteria = Criteria::create();
        $criteria
            // Открытые задачи
            ->andWhere(Criteria::expr()->eq("state", "pending"))
            ->orderBy([
                "planned_for" => "ASC"
            ]);

        return $contact->getTasks()->matching($criteria)->first();
    }
}