<?php

namespace App\MessageHandler;

use App\Entity as Entity;
use App\Message as Message;
use App\Service as Service;
use DateTime;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
final class AutodialerAddContactsHandler implements MessageHandlerInterface
{
    use DisableEntityListeners;


    private array $transferCounter = [];
    private int $contactAddCounter = 0;
    private ?DateTime $currentDateTime = null;

    public function __construct(
        private EntityManagerInterface       $entityManager,
        private MessageBusInterface          $messageBus,
        private Service\SSEPublisherService  $SSEPublisher,
        private Service\AutodialerCalculator $autodialerCalculator
    )
    {
    }

    /**
     * @param \App\Message\AutodialerAddContacts $message
     *
     * @throws \Exception
     */
    public function __invoke(Message\AutodialerAddContacts $message)
    {
        $memoryLimitOld = ini_get('memory_limit');
        ini_set('memory_limit', '1024M');

        $autodialer = $this->entityManager->getRepository(Entity\Autodialer::class)
            ->find($message->getAutodialerId());

        if (!$autodialer instanceof Entity\Autodialer) {
            throw new UnrecoverableMessageHandlingException("Autodialer not found");
        }

        try {
            $this->currentDateTime = new DateTime("now", new DateTimeZone("UTC"));

            $paginator = $this->entityManager
                ->getRepository(Entity\Contact::class)
                ->findContacts($message->getArguments());

            $total = $paginator->count();

            if ($total === 0) {
                return;
            }

            $contactIterator = $paginator->getQuery()->toIterable();
            $contactTransferLimit = 100;

            // Идентификаторы контактов
            $contactIds = [];
            while ($contactIterator->valid()) {
                /** @var \App\DTO\ContactItemDTO $contact */
                $contact = $contactIterator->current();

                $contactIds[] = $contact->getId();

                if (count($contactIds) >= $contactTransferLimit) {
                    // Передача контактов.
                    $this->addContactsToCall($contactIds, $message->getAutodialerId());

                    $contactIds = [];
                }

                $contactIterator->next();

                unset($contact);
            }

            if (count($contactIds) >= 0) {
                // Передаю остатки
                $this->addContactsToCall($contactIds, $message->getAutodialerId());
            }


            $autodialer = $this->entityManager->getRepository(Entity\Autodialer::class)->find($message->getAutodialerId());

            $this->autodialerCalculator->calculate($autodialer);

            $originator = $this->entityManager->getRepository(Entity\User::class)
                ->find($message->getOriginatorId());

            if ($originator instanceof Entity\User) {
                $this->makeSystemNotification($originator, "Добавлены контакты в автодозвон");
            }

            $this->entityManager->flush();
            $this->entityManager->clear();

            gc_collect_cycles();
            ini_set("memory_limit", $memoryLimitOld);
        } catch (Exception $exception) {
            // UnrecoverableMessageHandlingException позволит избежать повторных попыток
            throw new UnrecoverableMessageHandlingException($exception->getMessage());
        }
    }

    /**
     * @param array $contactIds
     * @param int   $autodialerId
     *
     * @return void
     * @throws \Doctrine\DBAL\Exception
     */
    private function addContactsToCall(array $contactIds, int $autodialerId)
    {
        $autodialer = $this->entityManager->getRepository(Entity\Autodialer::class)->find($autodialerId);

        $contactsIterator = $this->getContactsIterator($contactIds);

        // Процесс назначения ответственных.
        while ($contactsIterator->valid()) {
            $this->contactAddCounter = $this->contactAddCounter + 1;

            /** @var \App\Entity\Contact $contact */
            $contact = $contactsIterator->current();

            $this->insertIgnore(
                autodialerId: $autodialer->getId(),
                contactId: $contact->getId(),
                // Количество возможных попыток умножить на количество номеров контакта.
                attempts: $autodialer->getMaximumAttempts() * $contact->getPhones()->count()
            );


            unset($contact);
            $contactsIterator->next();
        }

        $this->entityManager->flush();
        $this->entityManager->clear();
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
     * @param \App\Entity\User $user
     * @param string           $message
     *
     * @return void
     */
    private function makeSystemNotification(Entity\User $user, string $message)
    {
        $notification = new Entity\Notification($user, $message);
        $notification->setIcon("mdi-check-circle-outline");

        $this->entityManager->persist($notification);
    }

    /**
     * @param int $autodialerId
     * @param int $contactId
     * @param int $attempts
     *
     * @return mixed
     * @throws \Doctrine\DBAL\Exception
     */
    private function insertIgnore(
        int $autodialerId,
        int $contactId,
        int $attempts
    ): mixed
    {
        $sql = "insert ignore  into autodialers_calls (
                    autodialer_id, 
                    contact_id, 
                    created_at, 
                    attempts_left
                ) 
                values (
                    :autodialer_id, 
                    :contact_id, 
                    :created_at, 
                    :attempts_left
                );";

        return $this->entityManager
            ->getConnection()
            ->executeQuery($sql, [
                "autodialer_id" => $autodialerId,
                "contact_id" => $contactId,
                "created_at" => $this->currentDateTime?->format("Y-m-d H:i:s") ?? null,
                "attempts_left" => $attempts,
            ]);
    }
}
