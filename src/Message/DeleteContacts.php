<?php


namespace Src\Message;


/**
 *
 */
final class DeleteContacts
{
    private int $user_id;
    private array $params;

    /**
     * @param array  $params
     * @param int    $user_id
     * @param string $format
     */
    public function __construct(array $params, int $user_id)
    {
        $this->user_id = $user_id;
        $this->params = $params;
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
}
