<?php


namespace Src\EventSubscriber;


use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Psr\Log\LoggerInterface;
use Src\Entity\User;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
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
    private LoggerInterface $logger;

    /**
     * KernelController constructor.
     *
     * @param EntityManagerInterface $entityManager
     * @param Security               $security
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        Security               $security,
        LoggerInterface        $logger
    )
    {
        $this->entityManager = $entityManager;
        $this->security = $security;
        $this->logger = $logger;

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
     */
    public function onTerminate()
    {
        $user = $this->security->getUser();
        if ($user instanceof User) {
            $user->setLastActivityAt(new DateTime());
            try {
                $this->entityManager->flush();
            } catch (Exception $exception) {
                $this->logger->critical($exception->getMessage(), $exception->getTrace());
            }
        }
    }
}