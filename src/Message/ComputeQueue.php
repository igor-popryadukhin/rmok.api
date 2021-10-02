<?php

namespace Src\Message;

/**
 * Вычисляет параметры очереди.
 */
final class ComputeQueue
{
    private int $user_id;


    /**
     * @param int $user_id
     */
    public function __construct(int $user_id)
    {
        $this->user_id = $user_id;
    }

    /**
     * @return int
     */
    public function getUserId(): int
    {
        return $this->user_id;
    }

}
