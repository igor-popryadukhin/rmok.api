<?php

namespace Src\Component\QueueStrategy\Strategy;

use Src\Component\QueueStrategy\StrategyInterface;
use Src\Entity as Entity;

/**
 * Strategy B
 */
class StrategyB implements StrategyInterface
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
     * Контакты без статуса - новый лиды, сортировка такая же, как и у поздних лидов.
     *
     * @param $data
     *
     * @return void
     */
    public function doAlgorithm($data): bool
    {
        $this->queue = $data->getQueue() ?? (new Entity\ContactsQueue($data))
                ->setWeight($this->weight)
                ->setColor($this->color);

        if ($data->getHistory()->count() == 0) {

            $this->queue = $data->getQueue() ?? (new Entity\ContactsQueue($data));
            $this->queue->setWeight($this->weight);
            $this->queue->setColor($this->color);
            $this->queue->setIcon(null);
            // $this->queue->setVisibleAfter(null);

            return true;
        }

        return false;
    }
}