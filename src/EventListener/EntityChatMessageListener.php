<?php


namespace App\EventListener;

use App\Entity as Entity;
use App\Service\SSEPublisherService;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class EntityChatMessageListener
{
    /**
     * EntityTaskListener constructor.
     *
     * @param \App\Service\SSEPublisherService $SSEPublisherService
     */
    public function __construct(
        private SSEPublisherService $SSEPublisherService
    )
    {}

    /**
     * @param \App\Entity\ChatMessage $message
     */
    public function postPersist(Entity\ChatMessage $message)
    {
        $this->sendSSE($message->getContact()->getId(), [
            "id" => $message->getId(),
            "out" => $message->getOut()
        ]);
    }

    /**
     * @param \App\Entity\ChatMessage $message
     */
    public function postUpdate(Entity\ChatMessage $message)
    {
        $this->sendSSE($message->getContact()->getId(), [
            "id" => $message->getId(),
            "out" => $message->getOut()
        ]);

    }

    /**
     *
     * @param int   $contactId
     * @param array $payload
     *
     * @return void
     */
    private function sendSSE(int $contactId, array $payload = []): void
    {
        $this->SSEPublisherService
            ->emitToTopic(
                topic: "contacts/$contactId/messages",
                payload: $payload,
                async: false,
                private: false,
                type: "messenger:message"
            );
    }
}