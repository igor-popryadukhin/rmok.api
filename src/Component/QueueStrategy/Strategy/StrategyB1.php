<?php

namespace Src\Component\QueueStrategy\Strategy;

use Src\Component\QueueStrategy\StrategyInterface;
use Src\Entity as Entity;

/**
 * Strategy B
 */
class StrategyB1 implements StrategyInterface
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
     * Контакты без статуса - новый лиды, сортировка такая же, как и у поздних лидов.
     *
     * @param $data
     *
     * @return void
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
                // Статусы
                $statuses = [
                    "Поздний лид"
                ];
                if (in_array($contactHistory->getStatus()->getName(), $statuses)) {
                    return true;
                }
            }
        }

        return false;
    }
}