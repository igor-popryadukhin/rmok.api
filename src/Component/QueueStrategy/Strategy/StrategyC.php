<?php

namespace Src\Component\QueueStrategy\Strategy;

use Src\Component\QueueStrategy\StrategyInterface;
use Src\Entity as Entity;

class StrategyC implements StrategyInterface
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
     * Второй звонок по поздним лидам, теперь они уже находятся в статусе "Текущий недозвон",
     * дата обновления статуса - сегодня, был "Поздний лид". Это критерии поиска контакта в базе
     *
     * @param $data
     *
     * @return bool
     */
    public function doAlgorithm($data): bool
    {
        $contactHistory = $data->getHistory()->last();

        if ($contactHistory instanceof Entity\ContactHistory) {
            if ($contactHistory->getStatus() instanceof Entity\Status) {
                if ($contactHistory->getStatus()->getName() == "Текущий недозвон") {
                    return true;
                }
            }
        }

        return false;
    }
}