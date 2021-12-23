<?php

namespace App\Message;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
final class SSEPublisher
{
    private bool $private = false;
    private string|null $id = null;
    private string|null $type = null;

    /**
     * @param array  $topics  Топик.
     * @param string $name    Имя события.
     * @param array  $payload Полезная нагрузка.
     */
    public function __construct(
        private array  $topics,
        private array  $payload = []
    )
    {}

    /**
     * @return array
     */
    public function getPayload(): array
    {
        return $this->payload;
    }

    /**
     * @return array
     */
    public function getTopics(): array
    {
        return $this->topics;
    }

    /**
     * @return string|null
     */
    public function getType(): ?string
    {
        return $this->type;
    }

    /**
     * @return bool
     */
    public function isPrivate(): bool
    {
        return $this->private;
    }

    /**
     * @param bool $private
     */
    public function setPrivate(bool $private): void
    {
        $this->private = $private;
    }

    /**
     * @return string|null
     */
    public function getId(): ?string
    {
        return $this->id;
    }

    /**
     * @param string|null $id
     */
    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    /**
     * @param string|null $type
     */
    public function setType(?string $type): void
    {
        $this->type = $type;
    }
}
