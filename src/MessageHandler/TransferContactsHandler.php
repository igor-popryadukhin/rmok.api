<?php

namespace Src\MessageHandler;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Src\Entity as Entity;
use Src\Message as Message;
use Src\Service as Service;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;
use Symfony\Component\Messenger\Stamp\DispatchAfterCurrentBusStamp;

/**
 * Передача контактов другому пользователю.
 */
final class TransferContactsHandler implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;
    private MessageBusInterface $messageBus;
    private Service\SSENotification $SSENotification;
    private array $transferCounter = [];
    private int $usleep = 0;
    private $lastWriteTime = 0;
    private int $contactTransferCounter = 0;

    public function __construct(
        EntityManagerInterface  $entityManager,
        MessageBusInterface     $messageBus,
        Service\SSENotification $SSENotification
    )
    {
        $this->entityManager = $entityManager;
        $this->messageBus = $messageBus;
        $this->SSENotification = $SSENotification;
    }

    /**
     * @param Message\TransferContacts $message
     *
     * @throws \Doctrine\DBAL\ConnectionException
     * @throws \Exception
     */
    public function __invoke(Message\TransferContacts $message)
    {
        $this->disableListeners(Entity\Task::class);
        $this->disableListeners(Entity\Contact::class);

        if ($this->entityManager->getFilters()->has("user_is_deleted")) {
            if ($this->entityManager->getFilters()->isEnabled("user_is_deleted")) {
                $this->entityManager->getFilters()->disable("user_is_deleted");
            }
        }

        $this->entityManager->getConnection()->getConfiguration()->setSQLLogger();

        $contactsPaginator = $this->entityManager
            ->getRepository(Entity\Contact::class)
            ->findContacts($message->getParams());

        $total = $contactsPaginator->count();
        $position = 0;
        if ($total === 0) {
            return;
        }

        switch ($total) {
            case ($total <= 100):
            {
                $this->usleep = 500;
                break;
            }
            case ($total < 500 && $total > 100):
            {
                $this->usleep = 400;
                break;
            }
        }

        $contactIterator = $contactsPaginator->getQuery()->toIterable();
        $contactTransferLimit = 50;
        $this->transferCounter = [];
        $contactIds = [];
        while ($contactIterator->valid()) {
            /** @var \Src\DTO\ContactItemDTO $contact */
            $contact = $contactIterator->current();

            $contactIds[] = $contact->getId();

            if (count($contactIds) >= $contactTransferLimit) {
                // Передача контактов.
                $this->transferContacts($contactIds, $message->getUserIds(), $message->getProjectId());
                $contactIds = [];
            }

            // Отправляю информацию о процессе передачи клиенту.
            $this->progress($position, $total, $message->getUserId());

            $contactIterator->next();
            $position++;

            if ($this->usleep > 0) {
                // Искуственная задержка, что бы клиент смог рассматреть процесс передачи малого количества контактов.
                usleep($this->usleep);
            }

            unset($contact);
        }

        if (count($contactIds) >= 0) {
            // Передаю остатки
            $this->transferContacts($contactIds, $message->getUserIds(), $message->getProjectId());
        }

        $originator = $this->entityManager->getRepository(Entity\User::class)->find($message->getUserId());

        if ($this->contactTransferCounter > 0) {

            // Информируем пользователя, который совершил передачу контактов.
            $this->messageBus->dispatch(
                (new Envelope(
                    new Message\SystemNotification(
                        sprintf("%d контакт(ов) успешно передан(ы)!", $this->contactTransferCounter),
                        $message->getUserId()
                    )
                ))->with(new DispatchAfterCurrentBusStamp())
            );


            // Создание системных уведомлений для каждого пользователя.
            foreach ($this->transferCounter as $user_id => $count) {
                $this->messageBus->dispatch(
                    (new Envelope(
                        new Message\SystemNotification(
                            sprintf("%s Вам передал %d контакт(ов)", $originator->getFullName(), $count),
                            $user_id
                        )
                    ))->with(new DispatchAfterCurrentBusStamp()),
                    [
                        new DelayStamp(5000),
                    ]
                );
            }
        }

        // 100% = Прогресс
        $this->progress($position, $total, $message->getUserId());
        sleep(1);
        $this->SSENotification->emit("contacts-transfer-process", [
            "message" => "Процесс завершён успешно.",
            "status" => "success",
        ], $message->getUserId());

        gc_collect_cycles();
    }

    /**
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
        if ($project instanceof Entity\Project) {
            $project = $this->entityManager->getRepository(Entity\Project::class)->find($projectId);
        }

        $usersIterator = (new ArrayCollection($this->entityManager->getRepository(Entity\User::class)->findBy([
            "id" => $userIds
        ])))->getIterator();

        $contactsIterator = $this->getContactsIterator($contactIds);

        $objects = []; // Для освобождения памяти.

        // Процесс назначения ответственных.
        while ($contactsIterator->valid()) {
            /** @var \Src\Entity\Contact $contact */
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

            $usersIterator->next();
            $contactsIterator->next();

            $this->contactTransferCounter = $this->contactTransferCounter + 1;
        }

        $this->entityManager->flush();
        $this->entityManager->clear();

        foreach ($objects as $key => $item) {
            unset($objects[$key]);
        }
    }

    /**
     * @param string $entityClassName
     *
     * @return void
     * @throws \Doctrine\Persistence\Mapping\MappingException
     * @throws \ReflectionException
     */
    private function disableListeners(string $entityClassName)
    {
        // Очистить слушателей ContactHistory при передаче истории.
        $metadata = $this->entityManager->getMetadataFactory()->getMetadataFor($entityClassName);
        foreach ($metadata->entityListeners as $event => $listeners) {
            foreach ($listeners as $key => $listener) {
                unset($listeners[$key]);
            }
            $metadata->entityListeners[$event] = $listeners;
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
     * @param int $position
     * @param int $total
     * @param int $user_id
     */
    private function progress(int $position, int $total, int $user_id)
    {
        if ($position == $total) {
            $this->sendProgress($position, $total, 100, $user_id);
            return;
        }

        $percent = round(($position * 100) / $total);
        $timeInterval = round((microtime(true) - $this->lastWriteTime));
        if ($timeInterval > 0.5) {
            $this->lastWriteTime = microtime(true);
            $this->sendProgress($position, $total, $percent, $user_id);
        }
    }

    /**
     * @param $position
     * @param $total
     * @param $percent
     * @param $user_id
     */
    private function sendProgress($position, $total, $percent, $user_id)
    {
        $this->SSENotification->emit("contacts-transfer-process", [
            "message" => "$position / $total",
            "status" => "progress",
            "total" => $total,
            "position" => $position,
            "percent" => $percent,
        ], $user_id);
    }
}
