<?php

namespace App\Component\QueueStrategy\Strategy;

use Doctrine\Common\Collections\Criteria;
use App\Component\QueueStrategy\StrategyInterface;
use App\Entity as Entity;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 * @version 0.0.2
 */
class StrategyE implements StrategyInterface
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
        $this->limit = $options["limit"] ?? 0;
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
     *
     * @param \App\Entity\Contact $data
     *
     * @return bool
     * @throws \Exception
     */
    public function doAlgorithm($data): bool
    {
        $this->queue = $data->getQueue() ?? new Entity\ContactsQueue($data);

        $contactHistory = $data->getHistory()->last();

        // Извлекаю два последних элемента истории
        $elements = $data->getHistory()->matching(Criteria::create()
            ->orderBy([
            "id" => "DESC"
            ])->setMaxResults(2)
        );

        if (count($elements) > 1) {
            if ( $elements->first()->getStatus() instanceof Entity\Status && $elements->last()->getStatus() instanceof Entity\Status) {
                // Если два последних элемента истории имеют статусы в заданном порядке.
                // 1 - Текущий недозвон
                // 2 - Недозвон
                // То текущее состояние не является верным для стратегии и нам необходимо вернуть false
                if ($elements->first()->getStatus()->getName() == "Текущий недозвон" && $elements->last()->getStatus()->getName() == "Недозвон") {
                    return false;
                }
            }
        }

        unset($elements);

        if ($contactHistory instanceof Entity\ContactHistory) {
            if ($contactHistory->getStatus() instanceof Entity\Status) {

                $statuses = [
                    "Текущий недозвон"
                ];

                if (in_array($contactHistory->getStatus()->getName(), $statuses)) {

                    // Посчитай сколько статусов Текущий недозвон
                    $CurrentUncalledCount = $data->getHistory()
                        ->matching(Criteria::create()
                            ->where(Criteria::expr()->eq("status_result", "Текущий недозвон"))
                            ->andWhere(Criteria::expr()->eq("project", $data->getProject())))
                        ->count();

                    $task = $this->getPendingTask($data);
                    if ($task instanceof Entity\Task) {
                        $this->queue->setIcon("mdi-clock-outline");
                        $this->queue->setVisibleAfter($task->getPlannedFor());
                    }

                    if ($CurrentUncalledCount > 1) {
                        $this->queue->setWeight(6);
                        $this->queue->setColor($this->color);
                        // $this->queue->setIcon(null);
                        // $this->queue->setVisibleAfter(null);

                        return true;
                    }

                    $this->queue->setWeight($this->weight);
                    $this->queue->setColor($this->color);
                    // $this->queue->setIcon(null);
                    // $this->queue->setVisibleAfter(null);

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