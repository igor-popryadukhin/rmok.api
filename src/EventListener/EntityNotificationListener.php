<?php


namespace App\EventListener;

use App\Entity as Entity;
use App\Service\SSEPublisherService;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class EntityNotificationListener
{
    /**
     *
     * @param \App\Service\SSEPublisherService                             $SSEPublisherService
     * @param \Symfony\Component\Serializer\Normalizer\NormalizerInterface $normalizer
     * @param string                                                       $sseSubscriberDomain
     */
    public function __construct(
        private SSEPublisherService $SSEPublisherService,
        private NormalizerInterface $normalizer,
        private string              $sseSubscriberDomain
    )
    {}

    /**
     * @param \App\Entity\Notification $notification
     *
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function postPersist(Entity\Notification $notification)
    {
        $this->SSEPublisherService
            ->emitToTopic(
                sprintf("%s/users/%d/event", $this->sseSubscriberDomain, $notification->getOwner()->getId()),
                $this->normalizer->normalize($notification),
                true,
                false,
                null,
                "system-notification"
            );
    }
}