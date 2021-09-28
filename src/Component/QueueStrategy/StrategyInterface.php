<?php

namespace Src\Component\QueueStrategy;

interface StrategyInterface
{
    public function support($data): bool;
    public function getWeight();
    public function getWeightColor();
    public function doAlgorithm($data): bool;
}