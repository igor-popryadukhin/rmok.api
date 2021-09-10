<?php

namespace Src\Message;

use DateTime;

/**
 *
 */
final class TransferContacts
{
    private array $contactIds;
    private array $userIds;
    private int $projectId = 0;
    private int $originator;

    /**
     * @param array $contactIds Массив идентификаторов контактов.
     * @param array $userIds    Массив идентификаторов пользователей системы.
     * @param int   $originator Идентификатор пользователя для системного информирования.
     */
    public function __construct(array $contactIds, array $userIds, int $originator)
     {
         $this->contactIds = $contactIds;
         $this->userIds = $userIds;
         $this->originator = $originator;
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
    public function getOriginator(): int
    {
        return $this->originator;
    }

    /**
     * @param int $projectId
     */
    public function setProjectId(int $projectId): void
    {
        $this->projectId = $projectId;
    }
}
