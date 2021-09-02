<?php

namespace Src\Service;

use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

/**
 *
 */
class SSENotification
{
    private HubInterface $sseHub;
    private string $subscriberDomain;

    /**
     * @param HubInterface $hub
     * @param string       $subscriberDomain
     */
    public function __construct(HubInterface $hub, string $subscriberDomain)
    {
        $this->sseHub = $hub;
        $this->subscriberDomain = $subscriberDomain;
    }

    /**
     * @param string $name
     * @param        $payload
     * @param int    $userId
     */
    public function emit(string $name, $payload, int $userId = 0)
    {
        $subscriberDomain = $this->subscriberDomain;
        if ($userId > 0) {
            $topics = [
                "$subscriberDomain/users/$userId/event"
            ];
        } else {
            $topics = [
                "$subscriberDomain/users/event"
            ];
        }

        $update = new Update($topics, json_encode([
            "name" => $name,
            "payload" => $payload
        ]), false, null, "event");

        $this->sseHub->publish($update);
    }
}