<?php

namespace Src\MessageHandler;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Src\Entity as Entity;
use Src\Message\SSENotification;
use Src\Message\SystemNotification;
use Src\Message\TransferContacts;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Передача контактов другому пользователю.
 */
final class TransferContactsHandler implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;
    private MessageBusInterface $messageBus;

    public function __construct(EntityManagerInterface $entityManager, MessageBusInterface $messageBus)
    {
        $this->entityManager = $entityManager;
        $this->messageBus = $messageBus;
    }

    /**
     * @param TransferContacts $message
     *
     * @throws \Doctrine\DBAL\ConnectionException
     */
    public function __invoke(TransferContacts $message)
    {
        $this->entityManager->getConnection()->getConfiguration()->setSQLLogger(null);
        $projectRepository = $this->entityManager->getRepository(Entity\Project::class);

        $usersCollection = $this->getUsers($message->getUserIds());

        if ($usersCollection->count() === 0) {
            return;
        }

        $usersIterator = $usersCollection->getIterator();
        $contactsIterator = $this->getContactsIterator($message->getContactIds());

        $this->entityManager->getConnection()->beginTransaction();

        $project = null;
        if ($message->getProjectId() > 0) {
            $project = $projectRepository->find($message->getProjectId());
        }

        $contactTransferCounter = 0;

        while ($contactsIterator->valid()) {
            $contact = $contactsIterator->current();

            if (!$contact instanceof Entity\Contact) {
                break;
            }

            if (!$usersIterator->valid()) {
                // Перемотка в начало
                $usersIterator->rewind();
            }

            /**@var Entity\User $targetUser */
            $targetUser = $usersIterator->current();

            $contact->setOwner($targetUser);

            // Опционально меняем проект
            if ($project instanceof Entity\Project) {
                $contact->setProject($project);
                $contact->setLastCallAt(null);
                $contact->setLastStatus(null);

                // TODO: Возможно потребуется логика восстановление предыдущего статуса.
            }

            $usersIterator->next();
            $contactsIterator->next();

            ++$contactTransferCounter;
        }

        try {
            $this->entityManager->flush();
            $this->entityManager->getConnection()->commit();
            $this->entityManager->getConnection()->setAutoCommit(true);

            if ($contactTransferCounter) {
                $this->messageBus
                    ->dispatch(
                        new SystemNotification(
                            $message->getUserId(),
                            sprintf("%d контакт(ов) успешно передан(ы)!", $contactTransferCounter)
                        ));

                $this->messageBus
                    ->dispatch(
                        new SSENotification("contacts-transferred", [], $message->getUserId()));
            }

        } catch (Exception $exception) {
            $this->entityManager->getConnection()->rollBack();
            throw $exception;
        }
    }

    private function getContactsIterator (array $ids): iterable
    {
        return $this->entityManager
            ->createQuery(sprintf("select c from %s c where c.id in (:ids)", Entity\Contact::class))
            ->toIterable([
                "ids" => $ids
            ]);
    }

    /**
     * @param array $ids
     *
     * @return ArrayCollection
     */
    private function getUsers (array $ids): ArrayCollection
    {
        return new ArrayCollection($this->entityManager->getRepository(Entity\User::class)->findBy(["id" => $ids]));
    }
}
