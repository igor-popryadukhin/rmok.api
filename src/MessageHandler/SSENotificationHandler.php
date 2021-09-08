<?php

namespace Src\MessageHandler;

use Exception;
use Src\Message\SSENotification;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

/**
 *
 */
final class SSENotificationHandler implements MessageHandlerInterface
{
    private HubInterface $sseHub;

    /**
     * @param HubInterface $hub
     */
    public function __construct(HubInterface $hub)
    {
        $this->sseHub = $hub;
    }

    /**
     * @param SSENotification $message
     *
     * @throws \Exception
     */
    public function __invoke(SSENotification $message)
    {
        try {
            $subscriber = $message->getSubscriber();
            $userId = $message->getUserId();
            if ($userId > 0) {
                $topics = [
                    "$subscriber/users/$userId/event"
                ];
            } else {
                $topics = [
                    "$subscriber/users/event"
                ];
            }

            $update = new Update($topics, json_encode([
                "name" => $message->getName(),
                "payload" => $message->getPayload()
            ]), false, null, "event");
            $this->sseHub->publish($update);
        } catch (Exception $exception) {

        }
    }
}
