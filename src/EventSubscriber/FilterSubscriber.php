<?php


namespace Src\EventSubscriber;


use Doctrine\ORM\EntityManagerInterface;
use Src\Entity as Entity;
use Src\Security\Voter\ContactVoter;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Security;

/**
 * Class FilterSubscriber
 *
 * @package Src\EventSubscriber
 */
class FilterSubscriber implements EventSubscriberInterface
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
            KernelEvents::CONTROLLER => "onKernelController",
        ];
    }

    /**
     * @param ControllerEvent $event
     */
    public function onKernelController(ControllerEvent $event)
    {
        $user = $this->security->getUser();
        if ($user instanceof Entity\User) {
            /*  Установка параметров для фильтров.  */

            // Коллекция фильтров
            $filtersCollection = $this->entityManager->getFilters();

            // Пользователь будет видеть контакты своей организации.
            if ($filtersCollection->has("organization")) {
                $this->entityManager
                    ->getFilters()
                    ->enable("organization")
                    ->setParameter("organization_id", $user->getOrganization()->getId());
            }

            if ($filtersCollection->has("owner")) {

                if ($this->security->isGranted(ContactVoter::SEE_ALL_CONTACTS)) {
                    // Отключаю фильтр по владельцу записи(ей).
                    // Пользователь будет видеть все доступные контакты.
                    $filtersCollection->disable("owner");
                } else {
                    // Включаю фильтр по владельцу записи(ей).
                    // Пользователь будет видеть только свои контакты.
                    $filtersCollection
                        ->enable("owner")
                        ->setParameter("owner_id", $user->getId());
                }
            }

            // Пользователь будет видеть контакты своего активного проекта
//            if ($filtersCollection->has("contacts_project") && $user->getProject() instanceof Entity\Project) {
//                $filtersCollection
//                    ->enable("contacts_project")
//                    ->setParameter("project_id", $user->getProject()->getId());
//            }
        }
    }
}