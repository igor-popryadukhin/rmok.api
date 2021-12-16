<?php

namespace App\Component\QueueStrategy\Strategy;

use Doctrine\Common\Collections\Criteria;
use App\Component\QueueStrategy\StrategyInterface;
use App\Entity as Entity;

/**
 * Новые лиды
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
     * @param \App\Entity\Contact $data
     *
     * @return bool
     */
    public function doAlgorithm($data): bool
    {
        $this->queue = $data->getQueue() ?? new Entity\ContactsQueue($data);

        // В текущем проекте
        $criteria = Criteria::create()
            ->where(Criteria::expr()->eq("project", $data->getProject()));

        if ($data->getHistory()->matching($criteria)->count() == 0) {

            $this->queue->setWeight($this->weight);
            $this->queue->setColor($this->color);

            return true;
        }

        return false;
    }
}