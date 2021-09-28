<?php

namespace Src\Component\QueueStrategy\Strategy;

use Src\Component\QueueStrategy\StrategyInterface;
use Src\Entity as Entity;

class StrategyA implements StrategyInterface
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
     * Статус "Поздний лид" со вчерашнего дня отсортированные по уменьшению локального времени клиента, т.е.
     * сначала самые дальние регионы к востоку
     *
     * @param \Src\Entity\Contact $data
     *
     * @return bool
     * @throws \Exception
     */
    public function doAlgorithm($data): bool
    {
        $this->weights = [];

//        // Вычисляем время клиента.
//        $clientDateTime = new \DateTime("now", $data->getOwner()->getTz());
//        $clientDateTime->setTimezone($data->getTimezone());
//
//        // Если у клиента на часах более 20 часов и ему ещё не звонили
//        if ((int)$clientDateTime->format("H") >= 20) {
//            if ($data->getHistory()->count() == 0) {
//                return true;
//            }
//        }
//        unset($clientDateTime);

        $contactHistory = $data->getHistory()->last();

        if ($contactHistory instanceof Entity\ContactHistory) {
            if ($contactHistory->getStatus() instanceof Entity\Status) {
                // Статусы
                $statuses = [
                    "Поздний лид"
                ];
                if (in_array($contactHistory->getStatus()->getName(), $statuses)) {
                    return true;
                }
            }
        }

        return false;
    }
}