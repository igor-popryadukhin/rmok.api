<?php


namespace App\EventListener;

use App\Entity as Entity;
use App\Service\SSEPublisherService;
use Doctrine\ORM\EntityManagerInterface;

/**
 *
 * Class EntityContactListener
 *
 * @package App\Listeners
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
    )
    {}

    /**
     * @param Entity\Contact $contact
     */
    public function preUpdate(Entity\Contact $contact)
    {
        // TODO: preUpdate
    }

    /**
     * @param \App\Entity\Contact $contact
     *
     * @return void
     */
    public function postUpdate(Entity\Contact $contact): void
    {
        // TODO: postUpdate
    }
}