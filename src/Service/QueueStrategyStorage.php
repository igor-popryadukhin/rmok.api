<?php

namespace App\Service;

/**
 *
 */
class QueueStrategyStorage
{
    private array $storage = [];

    /**
     * @param string $name
     * @param null           $default
     *
     * @return mixed|null
     */
    public function get(string $name, $default = null)
    {
        return $this->storage[$name] ?? $default;
    }


    /**
     * @param $name
     * @param $value
     *
     * @return mixed|null
     */
    public function set(string $name, $value)
    {
        return $this->storage[$name] = $value;
    }

    /**
     * @param $name
     *
     * @return void
     */
    public function delete(string $name)
    {
        unset($this->storage[$name]);
    }
}