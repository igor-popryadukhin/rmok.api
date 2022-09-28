<?php

namespace App\EventSubscriber;

use App\Entity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Security\Core\Security;

class RequestSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly Security $security
    ) {
    }

    /**
     * @return string[]
     */
    public static function getSubscribedEvents(): array
    {
        return [
            RequestEvent::class => 'onKernelRequest',
        ];
    }

    public function onKernelRequest(RequestEvent $event)
    {
        $request = $event->getRequest();

        if (!$event->isMainRequest()) {
            // don't do anything if it's not the master request
            return;
        }

        $user = $this->security->getUser();

        if ($user instanceof Entity\User) {
            $this->entityManager
                ->getFilters()
                ->enable('organization')
                ->setParameter('organization_id', $user->getOrganization()->getId());
        }

        $locale = $request->headers->get('Language', 'ru');
        $request->setLocale($locale);
    }
}
