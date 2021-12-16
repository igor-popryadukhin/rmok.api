<?php

namespace App\MessageHandler;

use App\Entity as Entity;
use App\Message as Message;
use App\Service as Service;
use DateTime;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
final class ContactsAddToAutodialerCallsHandler implements MessageHandlerInterface
{
    use DisableEntityListeners;


    private array $transferCounter = [];
    private int $usleep = 0;
    private $lastWriteTime = 0;
    private int $contactTransferCounter = 0;
    private ?DateTime $currentDateTime = null;

    public function __construct(
        private EntityManagerInterface  $entityManager,
        private MessageBusInterface     $messageBus,
        private Service\SSEPublisherService $SSEPublisher
    )
    {}

    /**
     * @param \App\Message\ContactsAddToAutodialerCalls $message
     *
     */
    public function __invoke(Message\ContactsAddToAutodialerCalls $message)
    {
        $this->currentDateTime = new DateTime("now", new DateTimeZone("UTC"));

        $paginator = $this->entityManager
            ->getRepository(Entity\Contact::class)
            ->findContacts($message->getParams());

        $total = $paginator->count();
        $position = 0;
        if ($total === 0) {
            return;
        }

        $contactIterator = $paginator->getQuery()->toIterable();
        $contactTransferLimit = 500;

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

            // Отправляю информацию о процессе передачи клиенту.
            $this->progress($position++, $total, $message->getUserId());

            $contactIterator->next();

            unset($contact);
        }

        if (count($contactIds) >= 0) {
            // Передаю остатки
            $this->addContactsToCall($contactIds, $message->getAutodialerId());
        }

        $originator = $this->entityManager->getRepository(Entity\User::class)->find($message->getUserId());



        // 100% = Прогресс
        $this->progress($position, $total, $message->getUserId());
        sleep(1);
        $this->SSEPublisher->emit("contacts-transfer-process", [
            "message" => "Процесс завершён успешно.",
            "status" => "success",
        ], $message->getUserId());

        $this->entityManager->flush();
        $this->entityManager->clear();

        gc_collect_cycles();
    }

    /**
     * @param array $contactIds
     * @param int   $autodialerId
     *
     * @return void
     */
    private function addContactsToCall(array $contactIds, int $autodialerId)
    {
        $autodialer = $this->entityManager->getRepository(Entity\Autodialer::class)->find($autodialerId);

        $contactsIterator = $this->getContactsIterator($contactIds);

        // Процесс назначения ответственных.
        while ($contactsIterator->valid()) {
            $this->contactTransferCounter = $this->contactTransferCounter + 1;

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
        $this->SSEPublisher->emit("contacts-transfer-process", [
            "message" => "$position / $total",
            "status" => "progress",
            "total" => $total,
            "position" => $position,
            "percent" => $percent,
        ], $user_id);
    }

    /**
     * @param int $autodialerId
     * @param int $contactId
     * @param int $attempts
     *
     * @return mixed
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
