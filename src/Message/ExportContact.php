<?php


namespace App\Message;


/**
 *
 */
final class ExportContact
{
    /**
     * @param array       $params
     * @param int         $user_id
     * @param string      $format
     * @param string|null $tabID
     */
    public function __construct(
        private array $params,
        private int $user_id,
        private string $format = "xlsx",
        private string|null $tabID = null
    )
    {}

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

    /**
     * @return string|null
     */
    public function getTabID(): ?string
    {
        return $this->tabID;
    }
}
