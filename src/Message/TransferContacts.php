<?php

namespace App\Message;

/**
 *
 */
final class TransferContacts
{
    private array $params;
    private array $userIds;
    private int $projectId;
    /** @var int Идентификатор пользователя от имени которого запущен воркер */
    private int $userId;

    /**
     * @param array $params
     * @param array $userIds Массив идентификаторов пользователей системы.
     * @param int   $userId  Идентификатор пользователя для системного информирования.
     */
    public function __construct(array $params, array $userIds, int $userId)
     {
         $this->params = $params;
         $this->userIds = $userIds;
         $this->userId = $userId;
     }

    /**
     * @return array
     */
    public function getParams(): array
    {
        return $this->params;
    }

    /**
     * @return array
     */
    public function getUserIds(): array
    {
        return $this->userIds;
    }

    /**
     * @return int
     */
    public function getProjectId(): int
    {
        return $this->projectId;
    }

    /**
     * @return int
     */
    public function getUserId(): int
    {
        return $this->userId;
    }

    /**
     * @param int $projectId
     */
    public function setProjectId(int $projectId): void
    {
        $this->projectId = $projectId;
    }
}
