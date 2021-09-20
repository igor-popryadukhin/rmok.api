<?php

namespace Src\Message;

/**
 *
 */
final class SSENotification
{

    private int $userId;
    private string $name;
    private ?string $subscriber = null;
    private array $payload;

    /**
     * @param string $name    Имя события.
     * @param array  $payload Полезная нагрузка.
     * @param int    $userId  Идентификатор пользователя.
     */
    public function __construct(string $name, array $payload = [], int $userId = 0)
    {
        $this->name = $name;
        $this->payload = $payload;
        $this->userId = $userId;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return int
     */
    public function getUserId(): int
    {
        return $this->userId;
    }

    /**
     * @param string $subscriber
     */
    public function setSubscriber(string $subscriber): void
    {
        $this->subscriber = $subscriber;
    }

    /**
     * @return array
     */
    public function getPayload(): array
    {
        return $this->payload;
    }
}
