<?php

namespace App\Service;

use App\Component\QueueStrategy\QueueStrategy;
use App\Component\QueueStrategy\Strategy;
use App\Component\QueueStrategy\StrategyInterface;
use App\Entity;
use App\Entity\Contact;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service QueueStrategyCompute.
 */
class QueueStrategyCompute
{
    private QueueStrategy $queueStrategy;
    private array $strategies;
    private EntityManagerInterface $entityManager;
    private array $storage = [];

    public function __construct(
        EntityManagerInterface $entityManager,
        QueueStrategyStorage $queueStrategyStorage
    ) {
        $this->entityManager = $entityManager;
        $this->queueStrategy = new QueueStrategy(new Strategy\StrategyA());

        $this->strategies = [
            // Занят. Перезвонить
            // Код уточнения данных Кросс МТС
            // @draft
            new Strategy\StrategyA([
                'weight' => 13,
                'color' => '#D90E0E',
            ]),

            // Поздний лид
            // Поздний лид (недозвон)
            new Strategy\StrategyA1([
                'weight' => 12,
                'color' => '#F56161',
            ]),

            // Новые лиды
            new Strategy\StrategyB([
                'weight' => 11,
            ]),

            // Поздний лид (текущий недозвон)
            new Strategy\StrategyC([
                'weight' => 10,
                'color' => '#FF8000',
            ]),

            // Обещает забрать
            new Strategy\StrategyD([
                'weight' => 9,
                'color' => '#72CC12',
                'storage' => $queueStrategyStorage,
            ]),

            // Текущий недозвон
            new Strategy\StrategyE([
                'weight' => 8,
                'color' => '#12CC88',
                'storage' => $queueStrategyStorage,
            ]),

            // ??????
            //            new Strategy\StrategyF([
            //                "weight" => 8,
            //                "color" => "#1272CC"
            //            ]),

            // Обещалка(текущий недозвон )
            new Strategy\StrategyH([
                'weight' => 5,
                'color' => '#1272CC',
            ]),

            // Обещалка(недозвон )
            new Strategy\StrategyI([
                'weight' => 4,
                'color' => '#1272CC',
            ]),

            // Недозвон
            new Strategy\StrategyJ([
                'weight' => 3,
                'color' => '#1272CC',
            ]),

            // Текущий недозвон после недозвона
            new Strategy\StrategyK([
                'weight' => 2,
                'color' => '#1272CC',
            ]),

            // Финальный недозвон
            new Strategy\StrategyL([
                'weight' => 1,
                'color' => '#1272CC',
            ]),
        ];
    }

    /**
     * Вычисляет позицию контакта в очереди.
     *
     * @param Contact $contact
     *
     * @return void
     */
    public function compute(Contact $contact)
    {
        $isChecked = false;
        /** @var StrategyInterface $strategy */
        foreach ($this->strategies as $strategy) {
            $this->queueStrategy->setStrategy($strategy); // Устанавливаю стратегию оценки.

            // Проверю, поддерживает ли стратегия передаваемый объект.
            if ($strategy->support($contact)) {
                if ($this->queueStrategy->check($contact)) {
                    $contact->setQueue($this->queueStrategy->getResult());
                    $isChecked = true; // Проверка пройдена, стратегия будет добавлена в базу данных.
                    break;
                }
            }
        }

        // Если ни одна стратегия не подошла, удаляем из очереди.
        if (false == $isChecked) {
            if ($contact->getQueue() instanceof Entity\ContactsQueue) {
                $this->entityManager->remove($contact->getQueue());
            }
        }
    }
}
