<?php

namespace App\MessageHandler;

use App\Entity as Entity;
use App\Message as Message;
use App\Message\ContactComputeQueue;
use App\Service as Service;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DispatchAfterCurrentBusStamp;

/**
 * Передача контактов другому пользователю.
 */
final class TransferContactsHandler implements MessageHandlerInterface
{
    use DisableEntityListeners;

    private array $transferCounter = [];

    /**
     * @param \Doctrine\ORM\EntityManagerInterface             $entityManager
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     * @param \App\Service\SSEPublisherService                 $SSEPublisherService
     */
    public function __construct(
        private EntityManagerInterface      $entityManager,
        private MessageBusInterface         $messageBus,
        private Service\SSEPublisherService $SSEPublisherService
    )
    {}

    /**
     * @param Message\TransferContacts $message
     *
     * @throws \Doctrine\DBAL\ConnectionException
     * @throws \Exception
     */
    public function __invoke(Message\TransferContacts $message)
    {
        $this->disableEntityListeners($this->entityManager, Entity\Task::class);
        $this->disableEntityListeners($this->entityManager,Entity\Contact::class);

        if ($this->entityManager->getFilters()->has("user_is_deleted")) {
            if ($this->entityManager->getFilters()->isEnabled("user_is_deleted")) {
                $this->entityManager->getFilters()->disable("user_is_deleted");
            }
        }

        $this->entityManager->getConnection()->getConfiguration()->setSQLLogger();

        $paginator = $this->entityManager
            ->getRepository(Entity\Contact::class)
            ->findContacts($message->getParams());

        $total = $paginator->count();
        $position = 0;
        if ($total === 0) {
            return;
        }

        $contactIterator = $paginator->getQuery()->toIterable();
        $contactTransferLimit = 50;
        $this->transferCounter = [];
        $contactIds = [];
        while ($contactIterator->valid()) {
            /** @var \App\DTO\ContactItemDTO $contact */
            $contact = $contactIterator->current();

            $contactIds[] = $contact->getId();

            if (count($contactIds) >= $contactTransferLimit) {
                // Передача контактов.
                $this->transferContacts($contactIds, $message->getUserIds(), $message->getProjectId());
                $contactIds = [];
            }

            $contactIterator->next();
            $position++;

            unset($contact);
        }

        if (count($contactIds) >= 0) {
            // Передаю остатки
            $this->transferContacts($contactIds, $message->getUserIds(), $message->getProjectId());
        }

        // Инициатор этого действия.
        $originator = $this->entityManager->getRepository(Entity\User::class)
            ->find($message->getOriginatorId());

        if ($originator instanceof Entity\User) {
            $this->entityManager
                ->persist((new Entity\Notification(
                    $originator,
                    sprintf("%d контакт(ов) успешно передан(ы)!", $total)
                ))->setIcon("mdi-check-circle-outline"));
        }

        // Создание системных уведомлений для каждого пользователя.
        foreach ($this->transferCounter as $userId => $count) {
            $user = $this->entityManager->getRepository(Entity\User::class)->find($userId);

            if ($user instanceof Entity\User) {
                $this->entityManager->persist((new Entity\Notification(
                    $user,
                    sprintf("%s Вам передал(а) %d контакт(ов)",
                        $originator->getFullName(),
                        $count
                    )
                ))->setIcon("mdi-check-circle-outline"));
            }
        }

        if ($total > 0) {
            $this->SSEPublisherService->emit("contacts-transferred", [], $message->getOriginatorId());
        }

        $this->entityManager->flush();
        $this->entityManager->clear();

        gc_collect_cycles();
    }

    /**
     * Осуществяет непосредственную передачу контактов.
     *
     * @param array $contactIds
     * @param array $userIds
     * @param int   $projectId
     *
     * @return void
     * @throws \Exception
     */
    private function transferContacts(array $contactIds, array $userIds, int $projectId = 0)
    {
        $project = null;
        if ($projectId > 0) {
            $project = $this->entityManager->getRepository(Entity\Project::class)
                ->find($projectId);
        }

        $usersIterator = (new ArrayCollection($this->entityManager->getRepository(Entity\User::class)->findBy([
            "id" => $userIds
        ])))->getIterator();

        $contactsIterator = $this->getContactsIterator($contactIds);

        $objects = []; // Для освобождения памяти.

        // Процесс назначения ответственных.
        while ($contactsIterator->valid()) {
            /** @var \App\Entity\Contact $contact */
            $contact = $contactsIterator->current();

            $objects[] = $contact;

            if (!$usersIterator->valid()) {
                // Перемотка в начало
                $usersIterator->rewind();
            }

            /**@var Entity\User $targetUser */
            $targetUser = $usersIterator->current();

            $contact->setOwner($targetUser);

            // Подсчёт количества операций для каждого пользователя.
            $this->transferCounter[$targetUser->getId()] = ($this->transferCounter[$targetUser->getId()] ?? 0) + 1;

            // Опционально меняем проект
            if ($project instanceof Entity\Project) {
                // Обязательно проверь, есть ли проект у контакта
                if ($contact->getProject() instanceof Entity\Project) {
                    if ($project->getId() != $contact->getProject()->getId()) {
                        $contact->setProject($project);
                        $contact->setLastCallAt(null);
                        $contact->setLastStatus(null);
                    }
                } else {
                    $contact->setProject($project);
                    $contact->setLastCallAt(null);
                    $contact->setLastStatus(null);
                }
            }

            // Передаю задачи
            /** @var Entity\Task $task */
            foreach ($contact->getTasks()->getIterator() as $task) {
                $task->setOwner($targetUser);
                $task->setProject($contact->getProject()); // Так же меняем проект задачи.
            }

            $usersIterator->next(); // Следующий пользователь.
            $contactsIterator->next(); // Следующий контакт.
        }

        $this->entityManager->flush();
        $this->entityManager->clear();

        foreach ($objects as $key => $item) {
            unset($objects[$key]);
        }
    }

    /**
     * @param array $ids
     *
     * @return iterable
     */
    private function getContactsIterator(array $ids): iterable
    {
        return $this->entityManager
            ->createQuery(sprintf("select c from %s c where c.id in (:ids)", Entity\Contact::class))
            ->toIterable([
                "ids" => $ids
            ]);
    }

    /**
     * Вычисляет параметры очереди.
     * @param int $user_id
     *
     * @return void
     */
    private function computeQueue(int $user_id)
    {
        $this->messageBus->dispatch(
            (new Envelope(
                new ContactComputeQueue($user_id)
            ))->with(new DispatchAfterCurrentBusStamp())
        );
    }
}
