<?php

namespace App\Message;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
final class AssignTagsForContacts
{
    /**
     * @param array $params
     * @param array $tag_ids
     * @param int   $originator_id
     */
    public function __construct(
        private array $params,
        private array $tag_ids,
        private int $originator_id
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
    public function getTagIds(): array
    {
        return $this->tag_ids;
    }

    /**
     * @return int
     */
    public function getOriginatorId(): int
    {
        return $this->originator_id;
    }
}
