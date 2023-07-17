<?php

namespace App\Component\Autodialer\Message;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
final class AMIOriginateEvent
{
    public function __construct(private array $params)
    {
    }

    /**
     * @param null $default
     */
    public function get(string $name, $default = null): mixed
    {
        return $this->params[$name] ?? $default;
    }

    public function has(string $name): bool
    {
        return key_exists($name, $this->params);
    }

    public function all(): array
    {
        return $this->params;
    }
}
