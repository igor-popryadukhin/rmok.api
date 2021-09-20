<?php

namespace Src\MessageHandler;

use Src\Message\SSENotification;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

/**
 *
 */
final class SSENotificationHandler implements MessageHandlerInterface
{
    private HubInterface $sseHub;
    private \Src\Service\SSENotification $SSENotification;

    /**
     * @param \Src\Service\SSENotification $SSENotification
     * @param HubInterface                 $hub
     */
    public function __construct(
        \Src\Service\SSENotification $SSENotification,
        HubInterface $hub
    )
    {
        $this->SSENotification = $SSENotification;
        $this->sseHub = $hub;
    }

    /**
     * @param SSENotification $message
     *
     * @throws \Exception
     */
    public function __invoke(SSENotification $message)
    {
        $this->SSENotification->emit($message->getName(), $message->getPayload(), $message->getUserId());
    }
}
