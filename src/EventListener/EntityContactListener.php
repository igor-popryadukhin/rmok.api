<?php

namespace App\EventListener;

use App\Entity;
use App\Service\SSEPublisherService;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Class EntityContactListener.
 */
class EntityContactListener
{
    /**
     * ContactHistoryListener constructor.
     *
     * @param EntityManagerInterface $entityManager
     */
    public function __construct(
        private SSEPublisherService $SSEPublisherService
    ) {
    }

    public function preUpdate(Entity\Contact $contact)
    {
        // TODO: preUpdate
    }

    /**
     * @param \App\Entity\Contact $contact
     */
    public function postUpdate(Entity\Contact $contact): void
    {
        // TODO: postUpdate
    }
}
