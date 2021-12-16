<?php

namespace App\Component\QueueStrategy;

/**
 *
 */
interface StrategyInterface
{
    public function support($data): bool;
    public function getResult();
    public function doAlgorithm($data): bool;
}