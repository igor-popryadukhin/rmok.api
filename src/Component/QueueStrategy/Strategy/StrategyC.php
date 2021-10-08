<?php

namespace Src\Component\QueueStrategy\Strategy;

use Src\Component\QueueStrategy\StrategyInterface;
use Src\Entity as Entity;

/**
 * Strategy C
 */
class StrategyC implements StrategyInterface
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
//        if ($data instanceof Entity\Contact && $data->getProject() instanceof Entity\Project) {
//            return $data->getProject()->getName() == "Халва - активации";
//        }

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
     * Второй звонок по поздним лидам, теперь они уже находятся в статусе "Текущий недозвон",
     * дата обновления статуса - сегодня, был "Поздний лид". Это критерии поиска контакта в базе
     *
     * @param $data
     *
     * @return bool
     */
    public function doAlgorithm($data): bool
    {
        $this->queue = $data->getQueue() ?? (new Entity\ContactsQueue($data))
                ->setWeight($this->weight)
                ->setColor($this->color);

        $contactHistory = $data->getHistory()->last();

        if ($contactHistory instanceof Entity\ContactHistory) {
            if ($contactHistory->getStatus() instanceof Entity\Status) {
                if ($contactHistory->getStatus()->getName() == "Текущий недозвон") {

                    $this->queue = $data->getQueue() ?? (new Entity\ContactsQueue($data));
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