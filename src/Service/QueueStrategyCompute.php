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
    private array $storage = [];

    /**
     *
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        QueueStrategyStorage $queueStrategyStorage
    )
    {
        $this->entityManager = $entityManager;
        $this->queueStrategy = new QueueStrategy(new Strategy\StrategyA());

        $this->strategies = [
            new Strategy\High(["weight" => 15, "color" => "#D800FDEB"]),
            new Strategy\StrategyA(["weight" => 14, "color" => "#D90E0E"]),
            new Strategy\StrategyA1(["weight" => 13, "color" => "#F56161"]),
            new Strategy\StrategyB(["weight" => 12, "color" => ""]),
            new Strategy\StrategyB1(["weight" => 11, "color" => "#FF8000"]),
           // new Strategy\StrategyC(["weight" => 10, "color" => "#FFDE20"]),                 // Текущий недозвон
            new Strategy\StrategyD([
                "weight" => 9,
                "color" => "#72CC12",
                "storage" => $queueStrategyStorage
                ]),    // Обещает забрать
            new Strategy\StrategyE([
                "weight" => 8,
                "color" => "#12CC88",
                "storage" => $queueStrategyStorage
            ]),                  // Текущий недозвон
            //                                  7
            new Strategy\StrategyF(["weight" => 6, "color" => "#1272CC"]),
            // new Strategy\StrategyG(["weight" => 5, "color" => "#1272CC"]),               // Текущий недозвон
            new Strategy\StrategyH(["weight" => 4, "color" => "#1272CC"]),
            new Strategy\StrategyI(["weight" => 3, "color" => "#1272CC"]),
            new Strategy\StrategyJ(["weight" => 2, "color" => "#1272CC"]),
            new Strategy\StrategyK(["weight" => 1, "color" => "#1272CC"]),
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