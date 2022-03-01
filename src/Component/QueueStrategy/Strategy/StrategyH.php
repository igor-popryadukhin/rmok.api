<?php

namespace App\Component\QueueStrategy\Strategy;

use App\Component\QueueStrategy\StrategyInterface;
use App\Entity as Entity;
use Doctrine\Common\Collections\Criteria;

class StrategyH implements StrategyInterface
{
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
     * Звоним статус "Обещалка(текущий недозвон)",
     * т.е. это бывшие статусы "Обещает забрать", которым недозвонились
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
                if ($contactHistory->getStatus()->getName() == "Обещалка(текущий недозвон )") {

                    $this->queue->setWeight($this->weight);
                    $this->queue->setColor($this->color);
                    $this->queue->setIcon(null);
                    $this->queue->setVisibleAfter(null);

                    $task = $this->getPendingTask($data);
                    if ($task instanceof Entity\Task) {
                        // Скрыть контакт до определённого времени.
                        $this->queue->setVisibleAfter($task->getPlannedFor());
                        $this->queue->setIcon("mdi-clock-outline");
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
                "planned_for" => "ASC" // Самая ближайшая задача.
            ]);

        try {
            return $contact->getTasks()->matching($criteria)->first();
        } finally {
            unset($criteria);
        }
    }
}