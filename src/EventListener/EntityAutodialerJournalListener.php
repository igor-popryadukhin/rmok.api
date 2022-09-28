<?php

namespace App\EventListener;

use App\Entity;
use App\Service\SSEPublisherService;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class EntityAutodialerJournalListener
{
    public function __construct(
        private SSEPublisherService $SSEPublisherService,
        private NormalizerInterface $normalizer,
        private string $sseSubscriberDomain
    ) {
    }

    /**
     * @param \App\Entity\AutodialerJournal $autodialerJournal
     *
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function postPersist(Entity\AutodialerJournal $autodialerJournal)
    {
        $this->SSEPublisherService
            ->emitToTopic(
                sprintf('%s/autodialer/%d/messages', $this->sseSubscriberDomain, $autodialerJournal->getAutodialer()->getId()),
                $this->normalizer->normalize($autodialerJournal),
                true,
                false,
                null,
                'autodialer-journal-change'
            );
    }
}
