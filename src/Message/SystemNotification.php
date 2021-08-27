<?php

namespace Src\Message;

/**
 *
 */
class SystemNotification
{
    private int $user_id;
    private string $message;
    private ?string $url = null;
    private string $priority = "normal";
    private ?string $link_type;

    public function __construct(string $message, int $user_id = 0, $link_type = null)
    {
        $this->user_id = $user_id;
        $this->message = $message;
        $this->link_type = $link_type;
    }

    /**
     * @return string
     */
    public function getMessage(): string
    {
        return $this->message;
    }

    /**
     * @return int
     */
    public function getUserId(): int
    {
        return $this->user_id;
    }

    /**
     * @return string
     */
    public function getUrl(): ?string
    {
        return $this->url;
    }

    /**
     * @param string $url
     */
    public function setUrl(string $url): void
    {
        $this->url = $url;
    }

    /**
     * @return string
     */
    public function getPriority(): string
    {
        return $this->priority;
    }

    /**
     * @param string $priority
     */
    public function setPriority(string $priority): void
    {
        $this->priority = $priority;
    }

    /**
     * @param mixed|string|null $link_type
     */
    public function setLinkType(?string $link_type): void
    {
        $this->link_type = $link_type;
    }

    /**
     * @return mixed|string|null
     */
    public function getLinkType(): ?string
    {
        return $this->link_type;
    }
}
