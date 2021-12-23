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
     * @param \App\Message\AutodialerAddContacts $message
     *
     * @throws \Exception
     */
    public function __invoke(Message\AutodialerAddContacts $message)
    {
        ini_set('memory_limit', '-1');
        $autodialer = $this->entityManager->getRepository(Entity\Autodialer::class)
            ->find($message->getAutodialerId());

        if (!$autodialer instanceof Entity\Autodialer) {
            throw new UnrecoverableMessageHandlingException("Autodialer not found");
        }

        try {
            $this->currentDateTime = new DateTime("now", new DateTimeZone("UTC"));

            $this->SSEPublisher->emit("contacts-add-to-autodialer", [
                "message" => "Поиск контактов",
                "status" => "progress",
            ], $message->getUserId(), false, $message->getTabID());

            $paginator = $this->entityManager
                ->getRepository(Entity\Contact::class)
                ->findContacts($message->getArguments());

            $total = $paginator->count();

            $this->SSEPublisher->emit("contacts-add-to-autodialer", [
                "message" => "Найдено $total",
                "status" => "progress",
            ], $message->getUserId(), false, $message->getTabID());

            $position = 0;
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

                // Отправляю информацию о процессе передачи клиенту.
                $this->progress($position++, $total, $message->getUserId(), $message->getTabID());

                $contactIterator->next();

                unset($contact);
            }

            if (count($contactIds) >= 0) {
                // Передаю остатки
                $this->addContactsToCall($contactIds, $message->getAutodialerId());
            }

            // 100% = Прогресс
            $this->progress($position, $total, $message->getUserId(), $message->getTabID());
            sleep(1);
            $this->SSEPublisher->emit("contacts-add-to-autodialer", [
                "message" => "Процесс завершён успешно.",
                "status" => "success",
            ], $message->getUserId(), false, $message->getTabID());

            // Пересчёт количества
            $autodialer->setContactsCount($autodialer->getCalls()->count());

            $this->entityManager->flush();
            $this->entityManager->clear();

            gc_collect_cycles();
        } catch (Exception $exception) {

            $this->SSEPublisher->emit("contacts-add-to-autodialer", [
                "message" => "Процесс завершился неудачей",
                "status" => "failure",
            ], $message->getUserId(), false, $message->getTabID());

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
     * @param int         $position
     * @param int         $total
     * @param int         $user_id
     * @param string|null $tabID
     */
    private function progress(int $position, int $total, int $user_id, ?string $tabID = null)
    {
        if ($position == $total) {
            $this->sendProgress($position, $total, 100, $user_id, $tabID);
            return;
        }

        $percent = round(($position * 100) / $total);
        $timeInterval = round((microtime(true) - $this->lastWriteTime));
        if ($timeInterval > 0.5) {
            $this->lastWriteTime = microtime(true);
            $this->sendProgress($position, $total, $percent, $user_id, $tabID);
        }
    }

    /**
     * @param      $position
     * @param      $total
     * @param      $percent
     * @param      $user_id
     * @param null $tabID
     */
    private function sendProgress($position, $total, $percent, $user_id, $tabID = null)
    {
        $this->SSEPublisher->emit("contacts-add-to-autodialer", [
            "message" => "$position / $total",
            "status" => "progress",
            "total" => $total,
            "position" => $position,
            "percent" => $percent,
        ], $user_id, false, $tabID);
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
