<?php

namespace Src\Component\QueueStrategy\Strategy;

use DateTime;
use Doctrine\Common\Collections\Criteria;
use Src\Component\QueueStrategy\StrategyInterface;
use Src\Entity as Entity;

class StrategyE implements StrategyInterface
{
    private $weight;
    private ?string $color;
    private ?Entity\ContactsQueue $queue = null;
    private int $counter = 0;
    private int $limit;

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
     * Новые лиды теперь находятся в статусе "Текущий недозвон",
     * если не перешли на другие статусы, критерии: Не было статуса сегодня,
     * потом стал "Текущий недозвон", дата присвоения статуса - сегодня, был один звонок
     *
     * @param \Src\Entity\Contact $data
     *
     */
    public function doAlgorithm($data): bool
    {
        $this->queue = $data->getQueue() ?? (new Entity\ContactsQueue($data))
                ->setWeight($this->weight)
                ->setColor($this->color);

        $start = (new DateTime())->setTime(0,0);
        $end = (new DateTime())->setTime(23,59, 59);

        /*
         * Последний звонок за сегодня
         */
        $criteria = Criteria::create();
        $criteria
            ->andWhere(Criteria::expr()
                ->gte("created_at", $start)
            )->andWhere(Criteria::expr()
                ->lte("created_at", $end)
            );

        $contactHistory = $data->getHistory()->matching($criteria)->last();

        unset($start, $end, $criteria);

        if ($contactHistory instanceof Entity\ContactHistory) {
            if ($contactHistory->getStatus() instanceof Entity\Status) {

                $statuses = [
                    "Текущий недозвон"
                ];

                if (in_array($contactHistory->getStatus()->getName(), $statuses)) {

                    $this->queue = $data->getQueue() ?? (new Entity\ContactsQueue($data));
                    $this->queue->setWeight($this->weight);
                    $this->queue->setColor($this->color);
                    $this->queue->setIcon(null);
                    // $this->queue->setVisibleAfter(null);

                    $task = $this->getPendingTask($data);
                    if ($task instanceof Entity\Task) {
                        // Скрыть контакт до определённого времени.
                        $this->queue->setVisibleAfter($task->getPlannedFor());
                        $this->queue->setIcon("mdi-fire");
                    }

                    if ($this->limit > 0) {
                        $this->counter = $this->counter + 1;

                        if ($this->counter >= $this->limit) {
                            $this->queue->setWeight(7);
                        }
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