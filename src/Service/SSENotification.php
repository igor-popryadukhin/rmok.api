<?php

namespace Src\Service;

use Exception;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

/**
 *
 */
class SSENotification
{
    private HubInterface $sseHub;
    private string $subscriberDomain;
    private LoggerInterface $logger;

    /**
     * @param \Psr\Log\LoggerInterface $logger
     * @param HubInterface             $hub
     * @param string                   $subscriberDomain
     */
    public function __construct(LoggerInterface $logger, HubInterface $hub, string $subscriberDomain)
    {
        $this->logger = $logger;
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

        try {
            $this->sseHub->publish($update);
        } catch (Exception $exception) {
            $this->logger->error("Не удалось выполнить публикацию SSE", [
                "message" => $exception->getMessage(),
                "message_previous" => $exception->getPrevious()->getMessage(),
                "file" => $exception->getFile(),
                "line" => $exception->getLine(),
                "stack_trace" => $exception->getTrace()
            ]);
        }
    }

    /**
     * Выполняет публикацию sse для административной панели.
     *
     * @param string $name
     * @param array  $payload
     *
     * @return void
     */
    public function emitAdministration(string $name, array $payload = [])
    {
        $subscriberDomain = $this->subscriberDomain;

        $topics = [
            "$subscriberDomain/administration"
        ];

        $update = new Update($topics, json_encode([
            "name" => $name,
            "payload" => $payload
        ]), false, null, "event");

        try {
            $this->sseHub->publish($update);
        } catch (Exception $exception) {
            $this->logger->error("Не удалось выполнить публикацию SSE", [
                "message" => $exception->getMessage(),
                "message_previous" => $exception->getPrevious()->getMessage(),
                "file" => $exception->getFile(),
                "line" => $exception->getLine(),
                "stack_trace" => $exception->getTrace()
            ]);
        }
    }
}