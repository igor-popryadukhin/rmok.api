<?php

namespace App\Component\QueueStrategy\Strategy;

use App\Component\QueueStrategy\StrategyInterface;
use App\Entity;
use DateInterval;
use DateTime;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 *
 * @version 0.0.2
 */
class StrategyA1 implements StrategyInterface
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
     * Статус "Поздний лид" должен быть до новых лидов, которые без статуса.
     *
     * @param \App\Entity\Contact $data
     */
    public function doAlgorithm($data): bool
    {
        $this->queue = $data->getQueue() ?? new Entity\ContactsQueue($data);

        $contactHistory = $data->getHistory()->last();

        if ($contactHistory instanceof Entity\ContactHistory) {
            if ($contactHistory->getStatus() instanceof Entity\Status) {
                // Наименования статусов.
                $statuses = [
                    'Поздний лид',
                    'Поздний лид (недозвон)',
                ];

                if (in_array($contactHistory->getStatus()->getName(), $statuses)) {
                    $this->queue->setWeight($this->weight);
                    $this->queue->setColor($this->color);
                    $this->queue->setIcon(null);

                    if (null == $this->queue->getVisibleAfter()) {
                        // Теперь контакт увидим только завтра.
                        //
                        $visibleAfter = new DateTime('now');
                        $visibleAfter->add(DateInterval::createFromDateString('1 day'));
                        $visibleAfter->setTime(0, 0);

                        $this->queue->setVisibleAfter($visibleAfter);
                    }

                    return true;
                }
            }
        }

        return false;
    }
}
