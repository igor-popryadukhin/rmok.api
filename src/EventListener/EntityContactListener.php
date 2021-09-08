<?php


namespace Src\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Src\Entity as Entity;

/**
 *
 * Class EntityContactListener
 *
 * @package Src\Listeners
 */
class EntityContactListener
{
    private EntityManagerInterface $entityManager;

    /**
     * ContactHistoryListener constructor.
     *
     * @param EntityManagerInterface $entityManager
     */
    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    /**
     * @param Entity\Contact $contact
     */
    public function preUpdate(Entity\Contact $contact)
    {
        // TODO: Разобрать в чём проблема
//        if ($contact->getLastStatus() instanceof Entity\Status) {
//            /*
//             * Последний статус контакта.
//             */
//            $contactLastStatus = new ContactLastStatus(
//                $contact,
//                $contact->getOwner(),
//                $contact->getProject(),
//                $contact->getLastStatus()
//            );
//
//            // Проверяю наличие установленного статуса.
//            if (!$contact->containsLastStatuses($contactLastStatus)) {
//                $this->entityManager->persist($contactLastStatus);
//            } else {
//                $contactLastStatus = $contact->getOwnLastStatus();
//
//                // Обновляю информацию о статусе.
//                $contactLastStatus->setStatus($contact->getLastStatus());
//            }
//        }
    }
}