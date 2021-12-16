<?php

namespace App\Message;

/**
 *
 */
final class ContactsAddToAutodialerCalls
{


    /**
     * @param array $params
     * @param array $autodialerId
     * @param int   $userId Идентификатор пользователя для системного информирования.
     */
    public function __construct(
        private array $params,
        private int $autodialerId,
        private int $userId
    ){}

    /**
     * @return array
     */
    public function getParams(): array
    {
        return $this->params;
    }

    /**
     * @return int
     */
    public function getAutodialerId(): int
    {
        return $this->autodialerId;
    }

    /**
     * @return int
     */
    public function getUserId(): int
    {
        return $this->userId;
    }
}
