<?php

namespace Src\Service;

use Doctrine\ORM\EntityManagerInterface;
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
    private EntityManagerInterface $entityManager;

    /**
     *
     */
    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
        $this->queueStrategy = new QueueStrategy(new Strategy\StrategyA());
        $this->strategies = [
            new Strategy\High(14, "#D800FDEB"),
            new Strategy\StrategyA(13, "#D90E0E"),
            new Strategy\StrategyA1(12, "#F56161"),
            new Strategy\StrategyB(11, ""),
            new Strategy\StrategyB1(10, "#FF8000"),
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

    /**
     * Вычисляет позицию контакта в очереди.
     *
     * @param \Src\Entity\Contact $contact
     *
     * @return void
     */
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
                    if ($this->queueStrategy->getResult() instanceof Entity\ContactsQueue) {
                        $contact->setQueue($this->queueStrategy->getResult());
                        $isChecked = true;
                    }
                    break;
                }
            }
        }

        // Если ни одна стратегия не подошла, удаляем из очереди.
        if ($isChecked == false) {
            if ($contact->getQueue() instanceof Entity\ContactsQueue) {
                $this->entityManager->remove($contact->getQueue());
            }
        }
    }
}