<?php

namespace App\Message;

/**
 * Подсчёт количества задач для пользователя.
 */
final class CalculateTaskPendingCount
{
    private int $userId;
    private array $params;

    /**
     * @param int $userId Идентификатор пользователя.
     */
    public function __construct(int $userId, array $params)
    {
        $this->userId = $userId;
        $this->params = $params;
    }

    /**
     * @return int
     */
    public function getUserId(): int
    {
        return $this->userId;
    }

    /**
     * @return array
     */
    public function getParams(): array
    {
        return $this->params;
    }
}
