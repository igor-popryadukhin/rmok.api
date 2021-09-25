<?php

namespace Src\Message;

/**
 *
 */
final class MakeReportAllCall
{
    /*
     * Add whatever properties & methods you need to hold the
     * data for this message class.
     */

    private array $parameters;
    private int $userId;

    /**
     * @param array $parameters
     * @param int   $userId
     */
    public function __construct(array $parameters, int $userId)
    {
        $this->parameters = $parameters;
        $this->userId = $userId;
    }

    /**
     * @param string $name
     * @param null   $default
     *
     * @return mixed
     */
    public function getParameter(string $name, $default = null)
    {
        return $this->parameters[$name] ?? $default;
    }

    /**
     * @param string $name
     *
     * @return bool
     */
    public function hasParameter(string $name)
    {
        return isset($this->parameters[$name]);
    }

    /**
     * @return array
     */
    public function getParameters(): array
    {
        return $this->parameters;
    }

    /**
     * @return int
     */
    public function getUserId(): int
    {
        return $this->userId;
    }
}
