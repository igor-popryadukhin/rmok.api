<?php

namespace App\Message;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
final class SSEPublisher
{

    /**
     * @param array  $topics  Топик.
     * @param string $name    Имя события.
     * @param array  $payload Полезная нагрузка.
     */
    public function __construct(
        private array  $topics,
        private string $name,
        private array  $payload = []
    )
    {}

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return array
     */
    public function getPayload(): array
    {
        return $this->payload;
    }

    /**
     * @return array
     */
    public function getTopics(): array
    {
        return $this->topics;
    }
}
