<?php

namespace Src\Bridge;

/**
 * Абстракция устанавливает интерфейс для «управляющей» части двух иерархий
 * классов. Она содержит ссылку на объект из иерархии Реализации и делегирует
 * ему всю настоящую работу.
 */
class AbstractionExecutor
{
    /**
     * @var Implementation
     */
    protected Implementation $implementation;

    /**
     */
    public function __construct()
    {}

    /**
     * @param Implementation $implementation
     */
    public function setImplementation(Implementation $implementation): void
    {
        $this->implementation = $implementation;
    }

    /**
     * @return string
     */
    public function exec(): string
    {
        return "Abstraction: Base operation with:\n" .
            $this->implementation->operationImplementation();
    }
}