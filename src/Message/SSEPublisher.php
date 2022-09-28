<?php

namespace App\Message;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
final class SSEPublisher
{
    private bool $private = false;
    private string|null $id = null;
    private string|null $type = null;

    /**
     * @param array  $topics  топик
     * @param string $name    имя события
     * @param array  $payload полезная нагрузка
     */
    public function __construct(
        private array $topics,
        private array $payload = []
    ) {
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public function getTopics(): array
    {
        return $this->topics;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function isPrivate(): bool
    {
        return $this->private;
    }

    public function setPrivate(bool $private): void
    {
        $this->private = $private;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): void
    {
        $this->id = $id;
    }

    public function setType(?string $type): void
    {
        $this->type = $type;
    }
}
