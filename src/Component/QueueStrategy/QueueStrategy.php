<?php

namespace App\Component\QueueStrategy;

class QueueStrategy
{
    /**
     * @var \App\Component\QueueStrategy\StrategyInterface
     */
    private StrategyInterface $strategy;

    /**
     * @param \App\Component\QueueStrategy\StrategyInterface $strategy
     */
    public function __construct(StrategyInterface $strategy)
    {
        $this->strategy = $strategy;
    }

    /**
     * @param \App\Component\QueueStrategy\StrategyInterface $strategy
     *
     * @return void
     */
    public function setStrategy(StrategyInterface $strategy)
    {
        $this->strategy = $strategy;
    }

    /**
     * @param $data
     *
     * @return bool
     */
    public function check($data): bool
    {
        return $this->strategy->doAlgorithm($data);
    }

    /**
     * @return mixed
     */
    public function getResult()
    {
        return $this->strategy->getResult();
    }
}