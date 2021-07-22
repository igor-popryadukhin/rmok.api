<?php

namespace Src\Component\CommandBus\Input;

/**
 *
 */
interface InputInterface
{
    public function getParameter(string $name, $default = null);
    public function hasParameter(string $name): bool;
    public function getParameters(): array;
}