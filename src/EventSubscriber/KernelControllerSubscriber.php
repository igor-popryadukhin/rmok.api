<?php

namespace App\EventSubscriber;

use App\Entity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\Security\Core\Security;

/**
 * Class KernelControllerSubscriber.
 */
class KernelControllerSubscriber implements EventSubscriberInterface
{
    private EntityManagerInterface $entityManager;
    private Security $security;

    /**
     * KernelController constructor.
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
            ControllerEvent::class => 'onKernelController',
        ];
    }

    public function onKernelController(ControllerEvent $event)
    {
        $user = $this->security->getUser();
        if ($user instanceof Entity\User) {
            if ($user->getTimezone() instanceof Entity\TimeZone) {
                // Устанавливаю часовой пояс по умолчанию, используемый всеми функциями
                // даты / времени в скрипте.
                date_default_timezone_set($user->getTimezone()->getName());
            }
        }
    }
}
