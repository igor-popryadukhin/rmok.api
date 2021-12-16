<?php

namespace App\Message;

/**
 *
 */
final class AssignTagsForContacts
{
    private int $user_id;
    private array $params;
    private array $tag_ids;

    /**
     * @param array  $params
     * @param int    $user_id
     * @param string $format
     */
    public function __construct(array $params, array $tag_ids, int $user_id)
    {
        $this->user_id = $user_id;
        $this->params = $params;
        $this->tag_ids = $tag_ids;
    }

    /**
     * @return int
     */
    public function getUserid(): int
    {
        return $this->user_id;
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
    public function getTagIds(): array
    {
        return $this->tag_ids;
    }
}
