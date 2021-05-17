<?php


namespace Src\Middleware;


use Doctrine\ORM\EntityManagerInterface;
use Src\Entity\User;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\Security\Core\Security;

/**
 * Class KernelController
 *
 * @package Src\Middleware
 */
class KernelController implements EventSubscriberInterface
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
            ControllerEvent::class => 'onKernelController',
        ];
    }

    /**
     * @param ControllerEvent $event
     */
    public function onKernelController(ControllerEvent $event)
    {
        $user = $this->security->getUser();
        if ($user instanceof User) {
            if ($user->getTz()) {
                // Установить часовой пояс пользователя.
                date_default_timezone_set($user->getTz()->getName());
            }
            if ($this->security->getUser()->isSuperAdmin()) {
                /*
                 *
                 */
                if ($event->getRequest()->query->has("organization_id")) {
                    $this->entityManager
                        ->getFilters()
                        ->enable("organization")
                        ->setParameter("organization_id", $event->getRequest()->get("organization_id"));
                } else {
                    $this->entityManager
                        ->getFilters()
                        ->disable("organization");
                }

            }
        }
    }
}