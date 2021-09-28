<?php

namespace Src\Service;

use Src\Component\QueueStrategy\QueueStrategy;
use Src\Component\QueueStrategy\Strategy as Strategy;
use Src\Entity as Entity;

/**
 * Service QueueStrategyCompute
 */
class QueueStrategyCompute
{
    private QueueStrategy $queueStrategy;
    private array $strategies;

    /**
     *
     */
    public function __construct()
    {
        $this->queueStrategy = new QueueStrategy(new Strategy\StrategyA());
        $this->strategies = [
            new Strategy\StrategyA(11, "#D90E0E"),
            new Strategy\StrategyB(10, "#E36A19"),
            new Strategy\StrategyC(9, "#FFDE20"),
            new Strategy\StrategyD(8, "#72CC12"),
            new Strategy\StrategyE(7, "#12CC88"),
            new Strategy\StrategyF(6,"#1272CC"),
            new Strategy\StrategyG(5,"#1272CC"),
            new Strategy\StrategyH(4,"#1272CC"),
            new Strategy\StrategyI(3,"#1272CC"),
            new Strategy\StrategyJ(2,"#1272CC"),
            new Strategy\StrategyK(1,"#1272CC"),
        ];
    }

    public function compute(Entity\Contact $contact)
    {
        $isChecked = false;
        /** @var \Src\Component\QueueStrategy\StrategyInterface $strategy */
        foreach ($this->strategies as $strategy)
        {
            $this->queueStrategy->setStrategy($strategy); // Устанавливаю стратегию оценки.

            // Проверю, поддерживает ли стратегия передаваемый объект.
            if ($strategy->support($contact)) {
                if ($this->queueStrategy->check($contact)) {
                    $isChecked = true;
                    $contact->setWeight($strategy->getWeight());
                    $contact->setWeightColor($strategy->getWeightColor());
                    break;
                }
            }
        }

        // Если вычисления не произошло, установи null
        if ($isChecked == false) {
            $contact->setWeight(null);
        }
    }
}