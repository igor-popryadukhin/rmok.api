<?php

namespace App\Component\QueueStrategy\Strategy;

use App\Component\QueueStrategy\StrategyInterface;
use App\Entity;
use DateInterval;
use DateTime;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class StrategyI implements StrategyInterface
{
    private $weight;
    private ?string $color;
    private ?Entity\ContactsQueue $queue = null;

    public function __construct(array $options = [])
    {
        $this->weight = $options['weight'] ?? 0;
        $this->color = $options['color'] ?? null;
    }

    /**
     * @param $data
     */
    public function support($data): bool
    {
        if ($data instanceof Entity\Contact && $data->getProject() instanceof Entity\Project) {
            return 'Халва - активации' == $data->getProject()->getName();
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
     * После назначение статуса "Обещалка(недозвон)" лид должен уходить на завтра.
     *
     * @param \App\Entity\Contact $data
     *
     * @throws \Exception
     */
    public function doAlgorithm($data): bool
    {
        $this->queue = $data->getQueue() ?? new Entity\ContactsQueue($data);

        $contactHistory = $data->getHistory()->last();

        if ($contactHistory instanceof Entity\ContactHistory) {
            if ($contactHistory->getStatus() instanceof Entity\Status) {
                if ('Обещалка(недозвон )' == $contactHistory->getStatus()->getName()) {
                    $this->queue->setWeight($this->weight);
                    $this->queue->setColor($this->color);
                    $this->queue->setInnerPriority($data->getCreatedAt()->getTimestamp());

                    // Теперь контакт увидим только завтра.
                    if (!$this->queue->getVisibleAfter() instanceof DateTime) {
                        // Дата и время на завтра.
                        $visibleAfter = new DateTime('now');
                        $visibleAfter->add(DateInterval::createFromDateString('1 day'));
                        $visibleAfter->setTime(0, 0);

                        $this->queue->setVisibleAfter($visibleAfter);
                        $this->queue->setIcon('mdi-clock-outline');
                    }

                    return true;
                }
            }
        }

        return false;
    }
}
