<?php

namespace App\Component\QueueStrategy\Strategy;

use App\Component\QueueStrategy\StrategyInterface;
use App\Entity;
use Doctrine\Common\Collections\Criteria;

/**
 * Новые лиды.
 */
class StrategyB implements StrategyInterface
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
     * Контакты без статуса - новый лиды, сортировка такая же, как и у поздних лидов.
     *
     * @param \App\Entity\Contact $data
     */
    public function doAlgorithm($data): bool
    {
        $this->queue = $data->getQueue() ?? new Entity\ContactsQueue($data);

        // В текущем проекте
        $criteria = Criteria::create()
            ->where(Criteria::expr()->eq('project', $data->getProject()));

        if (0 == $data->getHistory()->matching($criteria)->count()) {
            $this->queue->setWeight($this->weight);
            $this->queue->setColor($this->color);

            return true;
        }

        return false;
    }
}
