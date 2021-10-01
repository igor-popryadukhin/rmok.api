<?php

namespace Src\Component\QueueStrategy;

class QueueStrategy
{
    /**
     * @var \Src\Component\QueueStrategy\StrategyInterface
     */
    private StrategyInterface $strategy;

    /**
     * @param \Src\Component\QueueStrategy\StrategyInterface $strategy
     */
    public function __construct(StrategyInterface $strategy)
    {
        $this->strategy = $strategy;
    }

    /**
     * @param \Src\Component\QueueStrategy\StrategyInterface $strategy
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