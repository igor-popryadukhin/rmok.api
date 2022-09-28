<?php

namespace App\EventListener;

use App\Entity;
use App\Service\SSEPublisherService;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class EntityChatMessageListener
{
    /**
     * EntityTaskListener constructor.
     */
    public function __construct(
        private SSEPublisherService $SSEPublisherService
    ) {
    }

    /**
     * @param \App\Entity\ChatMessage $message
     */
    public function postPersist(Entity\ChatMessage $message)
    {
        $this->sendSSE($message->getContact()->getId(), [
            'id' => $message->getId(),
            'out' => $message->getOut(),
        ]);
    }

    /**
     * @param \App\Entity\ChatMessage $message
     */
    public function postUpdate(Entity\ChatMessage $message)
    {
        $this->sendSSE($message->getContact()->getId(), [
            'id' => $message->getId(),
            'out' => $message->getOut(),
        ]);
    }

    private function sendSSE(int $contactId, array $payload = []): void
    {
        $this->SSEPublisherService
            ->emitToTopic(
                topic: "contacts/$contactId/messages",
                payload: $payload,
                type: 'messenger:message'
            );
    }
}
