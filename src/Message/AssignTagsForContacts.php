<?php

namespace Src\Message;

/**
 *
 */
final class AssignTagsForContacts
{
    private array $tagIds;
    private array $contactIds;
    private int $userId;

    /**
     * @param array $tagIds     Идентификаторы тегов.
     * @param array $contactIds Идентификаторы контактов.
     * @param int   $userId     Идентификатор пользователя для системного информирования.
     */
    public function __construct(array $tagIds, array $contactIds, int $userId)
    {
        $this->tagIds = $tagIds;
        $this->contactIds = $contactIds;
        $this->userId = $userId;
    }

    /**
     * @return array
     */
    public function getTagIds(): array
    {
        return $this->tagIds;
    }

    /**
     * @return array
     */
    public function getContactIds(): array
    {
        return $this->contactIds;
    }

    /**
     * @return int
     */
    public function getUserId(): int
    {
        return $this->userId;
    }
}
