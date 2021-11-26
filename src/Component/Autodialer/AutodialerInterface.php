<?php

namespace Src\Component\Autodialer;

use Src\Entity\AutodialerParams;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
interface AutodialerInterface
{
    public function execute(AutodialerParams $params): void;
}