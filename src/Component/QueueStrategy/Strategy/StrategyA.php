<?php

namespace App\Component\QueueStrategy\Strategy;

use App\Component\QueueStrategy\StrategyInterface;
use App\Entity as Entity;
use Doctrine\Common\Collections\Criteria;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 * @version 0.0.1
 */
class StrategyA implements StrategyInterface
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
     * Статус "Поздний лид" со вчерашнего дня отсортированные по уменьшению локального времени клиента, т.е.
     * сначала самые дальние регионы к востоку
     *
     * @param \App\Entity\Contact $data
     *
     * @return bool
     */
    public function doAlgorithm($data): bool
    {
        $this->queue = $data->getQueue() ?? new Entity\ContactsQueue($data);

        $contactHistory = $data->getHistory()->last();

        if ($contactHistory instanceof Entity\ContactHistory) {
            if ($contactHistory->getStatus() instanceof Entity\Status) {
                // Статусы
                $statuses = [
                    "Занят. Перезвонить",
                    "Код уточнения данных Кросс МТС"
                ];
                if (in_array($contactHistory->getStatus()->getName(), $statuses)) {

                    $this->queue->setWeight($this->weight);
                    $this->queue->setColor($this->color);
                    $this->queue->setIcon(null);

                    $task = $this->getPendingTask($contactHistory->getContact());
                    if ($task instanceof Entity\Task) {

                        // Текущий контакт будет виден после
                        $this->queue->setVisibleAfter($task->getPlannedFor());
                        $this->queue->setIcon("mdi-clock-outline"); // Горящий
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