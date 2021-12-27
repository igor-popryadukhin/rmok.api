<?php

namespace App\Message;

/**
 *
 */
final class TransferContacts
{
    /**
     * @param array $params
     * @param array $userIds      Массив идентификаторов пользователей системы.
     * @param int   $originatorId Идентификатор пользователя для системного информирования.
     */
    public function __construct(
        private array $params,
        private array $userIds,
        private int $originatorId
    )
     {}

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
    public function getOriginatorId(): int
    {
        return $this->originatorId;
    }

    /**
     * @param int $projectId
     */
    public function setProjectId(int $projectId): void
    {
        $this->projectId = $projectId;
    }
}
