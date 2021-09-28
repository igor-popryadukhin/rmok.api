<?php

namespace Src\Component\QueueStrategy\Strategy;

use DateTime;
use Doctrine\Common\Collections\Criteria;
use Src\Component\QueueStrategy\StrategyInterface;
use Src\Entity as Entity;

class StrategyE implements StrategyInterface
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
     * Новые лиды теперь находятся в статусе "Текущий недозвон",
     * если не перешли на другие статусы, критерии: Не было статуса сегодня,
     * потом стал "Текущий недозвон", дата присвоения статуса - сегодня, был один звонок
     *
     * @param \Src\Entity\Contact $data
     *
     * @return bool
     */
    public function doAlgorithm($data): bool
    {
        $start = (new DateTime())->setTime(0,0);
        $end = (new DateTime())->setTime(23,59, 59);

        /*
         * Последний звонок за сегодня
         */
        $criteria = Criteria::create();
        $criteria
            ->andWhere(Criteria::expr()
                ->gte("created_at", $start)
            )->andWhere(Criteria::expr()
                ->lte("created_at", $end)
            );

        $contactHistory = $data->getHistory()->matching($criteria)->last();

        unset($start, $end, $criteria);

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