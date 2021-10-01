<?php

namespace Src\Component\QueueStrategy\Strategy;

use Doctrine\Common\Collections\Criteria;
use Src\Component\QueueStrategy\StrategyInterface;
use Src\Entity as Entity;


class StrategyA implements StrategyInterface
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
     * Статус "Поздний лид" со вчерашнего дня отсортированные по уменьшению локального времени клиента, т.е.
     * сначала самые дальние регионы к востоку
     *
     * @param \Src\Entity\Contact $data
     *
     * @return bool
     */
    public function doAlgorithm($data): bool
    {
        $this->queue = $data->getQueue() ?? (new Entity\ContactsQueue($data))
                ->setWeight($this->weight)
                ->setColor($this->color);

        $this->queue->setIcon(null);
        $this->queue->setVisibleAfter(null);

        if ($data->getHistory()->count() == 0) {
            return true;
        }

        $contactHistory = $data->getHistory()->last();

        if ($contactHistory instanceof Entity\ContactHistory) {
            if ($contactHistory->getStatus() instanceof Entity\Status) {
                // Статусы
                $statuses = [
                    "Занят. Перезвонить",
                    "Поздний лид",
                    "Код уточнения данных Кросс МТС",
                ];
                if (in_array($contactHistory->getStatus()->getName(), $statuses)) {

                    $task = $this->getPendingTask($contactHistory->getContact());
                    if ($task instanceof Entity\Task) {
                        $this->queue->setVisibleAfter($task->getPlannedFor());
                        $this->queue->setIcon("mdi-fire"); // Горящий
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
     * @return void
     */
    private function makeQueue(Entity\Contact $contact)
    {
        if (!$contact->getQueue() instanceof Entity\ContactsQueue) {
            $queue = new Entity\ContactsQueue($contact);
            $contact->setQueue($queue);
        }

        $contact->getQueue()->setWeight($this->weight);
        $contact->getQueue()->setColor($this->color);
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