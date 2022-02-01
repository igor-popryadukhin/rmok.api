<?php


namespace App\EventListener;

use App\Entity as Entity;
use App\Message\ContactComputeQueue;
use App\Service\SSEPublisherService;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class EntityChatMessageListener
{
    /**
     * EntityTaskListener constructor.
     *
     * @param \App\Service\SSEPublisherService                 $SSEPublisherService
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     */
    public function __construct(
        private SSEPublisherService $SSEPublisherService
    )
    {
    }

    /**
     * @param \App\Entity\ChatMessage $message
     */
    public function postPersist(Entity\ChatMessage $message)
    {
        $this->sendSSE($message->getOwner()->getId());
    }

    /**
     * @param \App\Entity\ChatMessage $message
     */
    public function postUpdate(Entity\ChatMessage $message)
    {
        $this->sendSSE($message->getOwner()->getId());

    }

    /**
     * Ставит в очередь на отправку уведомлений.
     *
     * @param int $userId
     *
     * @return void
     */
    private function sendSSE(int $userId)
    {
        $this->SSEPublisherService->emit("messenger-message", [], $userId, true);
    }
}