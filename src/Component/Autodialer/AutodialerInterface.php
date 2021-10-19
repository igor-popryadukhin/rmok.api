<?php

namespace Src\Component\Autodialer;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
interface AutodialerInterface
{
    public function execute(mixed $data): void;
}