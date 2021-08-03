<?php

namespace Src\Service;

use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

/**
 *
 */
class SSEPublisher
{
    private HubInterface $hub;

    public function __construct(HubInterface $hub)
    {
        $this->hub = $hub;
    }

    /**
     * @param string $event
     * @param array  $data
     * @param int    $userId
     */
    public function publishEvent(string $event, array $data, int $userId = 0)
    {

        if ($userId > 0) {
            $topics = [
                "http://84.201.160.194:3000/users/$userId/event"
            ];
        } else {
            $topics = [
                "http://84.201.160.194:3000/users/event"
            ];
        }

        $update = new Update($topics, json_encode([
            "name" => $event,
            "payload" => $data
        ]), false, null, "event");
        $this->hub->publish($update);
    }
}