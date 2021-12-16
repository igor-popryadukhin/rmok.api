<?php


namespace App\Message;


/**
 *
 */
final class ExportContact
{
    private int $user_id;
    private array $params;
    private string $format;

    /**
     * @param array  $params
     * @param int    $user_id
     * @param string $format
     */
    public function __construct(array $params, int $user_id, string $format = "xlsx")
    {
        $this->user_id = $user_id;
        $this->params = $params;
        $this->format = $format;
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
     * @return string
     */
    public function getFormat(): string
    {
        return $this->format;
    }
}
