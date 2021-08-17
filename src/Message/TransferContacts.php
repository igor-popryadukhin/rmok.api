<?php

namespace Src\Message;

/**
 *
 */
final class TransferContacts
{
    private array $contactIds;
    private array $userIds;
    private int $projectId;
    private int $userId;

    /**
     * @param array $contactIds Массив идентификаторов контактов.
     * @param array $userIds    Массив идентификаторов пользователей системы.
     * @param int   $projectId  Идентификатор проекта.
     * @param int   $userId     Идентификатор пользователя для системного информирования.
     */
    public function __construct(array $contactIds, array $userIds, int $projectId, int $userId)
     {
         $this->contactIds = $contactIds;
         $this->userIds = $userIds;
         $this->projectId = $projectId;
         $this->userId = $userId;
     }

    /**
     * @return array
     */
    public function getContactIds(): array
    {
        return $this->contactIds;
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
}
