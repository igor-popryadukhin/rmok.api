<?php

namespace Src\Component\QueueStrategy\Strategy;

use DateInterval;
use DateTime;
use Src\Component\QueueStrategy\StrategyInterface;
use Src\Entity as Entity;

class StrategyI implements StrategyInterface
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
     * После назначение статуса "Обещалка(недозвон)" лид должен уходить на завтра
     *
     * @param \Src\Entity\Contact $data
     *
     * @return bool
     * @throws \Exception
     */
    public function doAlgorithm($data): bool
    {
        $this->queue = $data->getQueue() ?? (new Entity\ContactsQueue($data))
                ->setWeight($this->weight)
                ->setColor($this->color);

        $contactHistory = $data->getHistory()->last();

        if ($contactHistory instanceof Entity\ContactHistory) {
            if ($contactHistory->getStatus() instanceof Entity\Status) {
                if ($contactHistory->getStatus()->getName() == "Обещалка(недозвон )") {

                    $this->queue = $data->getQueue() ?? (new Entity\ContactsQueue($data));
                    $this->queue->setWeight($this->weight);
                    $this->queue->setColor($this->color);
                    $this->queue->setIcon("mdi-fire");
                    // $this->queue->setVisibleAfter(null);

                    // Теперь контакт увидим только завтра.
                    if ($this->queue->getVisibleAfter() instanceof DateTime) {
                        if ($this->queue->getVisibleAfter()->getTimestamp() > 1) {
                            $visibleAfter = new DateTime("now");
                            $visibleAfter->add(DateInterval::createFromDateString("1 day"));
                            $visibleAfter->setTime(0, 0);

                            $this->queue->setVisibleAfter($visibleAfter);
                        }
                    }

                    return true;
                }
            }
        }

        return false;
    }
}