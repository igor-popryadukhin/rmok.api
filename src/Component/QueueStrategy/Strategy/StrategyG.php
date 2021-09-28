<?php

namespace Src\Component\QueueStrategy\Strategy;

use Src\Component\QueueStrategy\StrategyInterface;
use Src\Entity as Entity;

class StrategyG implements StrategyInterface
{
    private $weight;
    private ?string $weightColor;

    /**
     * @param null $weight
     */
    public function __construct($weight = null, ?string $weightColor = null)
    {
        $this->weight = $weight;
        $this->weightColor = $weightColor;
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
    public function getWeight()
    {
        return  $this->weight;
    }

    /**
     * @return mixed
     */
    public function getWeightColor()
    {
        return $this->weightColor;
    }

    /**
     * Третий раз звоним новым лидам, критерии те же, что и в шаге 5, отличие в том,
     * что в истории уже два звонка было
     *
     * @param \Src\Entity\Contact $data
     *
     * @return bool
     */
    public function doAlgorithm($data): bool
    {

        if ($data->getHistory(true)->count() >= 2) {
            // В истории 2 и более записей.

            $contactHistory = $data->getHistory()->last();

            if ($contactHistory instanceof Entity\ContactHistory) {
                if ($contactHistory->getStatus() instanceof Entity\Status) {
                    if ($contactHistory->getStatus()->getName() == "Текущий недозвон") {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}