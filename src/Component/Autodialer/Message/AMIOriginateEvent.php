<?php

namespace App\Component\Autodialer\Message;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
final class AMIOriginateEvent
{
    public function __construct(private array $params)
    {}

    /**
     * @param string $name
     * @param null   $default
     *
     * @return mixed
     */
    public function get(string $name, $default = null): mixed
    {
        return $this->params[$name] ?? $default;
    }

    /**
     * @param string $name
     *
     * @return bool
     */
    public function has(string $name): bool
    {
        return key_exists($name, $this->params);
    }

    /**
     * @return array
     */
    public function all(): array
    {
        return $this->params;
    }
}