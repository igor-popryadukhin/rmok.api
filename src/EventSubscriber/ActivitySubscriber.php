<?php


namespace Src\EventSubscriber;


use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Src\Entity\User;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Security;

/**
 * Class ActivitySubscriber
 *
 * @package Src\EventSubscriber
 */
class ActivitySubscriber implements EventSubscriberInterface
{
    private EntityManagerInterface $entityManager;
    private Security $security;

    /**
     * KernelController constructor.
     *
     * @param EntityManagerInterface $entityManager
     * @param Security               $security
     */
    public function __construct(EntityManagerInterface $entityManager, Security $security)
    {
        $this->entityManager = $entityManager;
        $this->security = $security;

    }

    /**
     * @return string[]
     */
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::TERMINATE => [['onTerminate', 20]],
        ];
    }

    /**
     * @param ControllerEvent $event
     */
    public function onTerminate()
    {
        $user = $this->security->getUser();
        if ($user instanceof User) {
            $user->setLastActivityAt(new DateTime());
            $this->entityManager->flush();
        }
    }
}