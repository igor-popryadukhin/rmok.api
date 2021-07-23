<?php

namespace Src\Bridge;

/**
 *
 */
class ConcreteImplementationB implements Implementation
{
    /**
     * @return string
     */
    public function operationImplementation(): string
    {
        return "ConcreteImplementationB: Here's the result on the platform B.\n";
    }
}
