<?php

namespace App\Component\QueueStrategy\Strategy;

use App\Component\QueueStrategy\StrategyInterface;
use App\Entity as Entity;

class StrategyF implements StrategyInterface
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
     * Звоним оставшуюся часть "Обещает забрать".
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
                    // $this->queue->setVisibleAfter(null);

                    return true;
                }
            }
        }

        return false;
    }
}