<?php

namespace Src\MessageHandler;

use DateInterval;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Exception;
use Psr\Log\LoggerInterface;
use Src\Entity as Entity;
use Src\Message\ContactComputeQueue;
use Src\Service\QueueStrategyCompute;
use Src\Service\SSENotification;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

/**
 *
 */
class ContactComputeQueueHandler implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;
    private QueueStrategyCompute $queueStrategyCompute;
    private SSENotification $SSENotification;
    private $lastWriteTime = 0;
    private LoggerInterface $logger;

    /**
     * @param \Doctrine\ORM\EntityManagerInterface $entityManager
     * @param \Src\Service\QueueStrategyCompute    $queueStrategyCompute
     * @param \Src\Service\SSENotification         $SSENotification
     * @param \Psr\Log\LoggerInterface             $logger
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        QueueStrategyCompute   $queueStrategyCompute,
        SSENotification        $SSENotification,
        LoggerInterface        $logger
    )
    {
        $this->entityManager = $entityManager;
        $this->queueStrategyCompute = $queueStrategyCompute;
        $this->SSENotification = $SSENotification;
        $this->logger = $logger;
    }

    /**
     * @param \Src\Message\ContactComputeQueue $message
     *
     * @return void
     */
    public function __invoke(ContactComputeQueue $message)
    {
        try {
            $user = $this->entityManager->getRepository(Entity\User::class)->find($message->getUserId());
            date_default_timezone_set($user->getTimezone()->getName());

            $queueLastComputed = new DateTime(); // Время последнего вычисления.
            $batchSize = 100; // Количество итераций для фиксации.
            $i = 0;

            if (empty($message->getContactIds())) {
                $paginator = $this->getContacts($user->getId(), $user->getProject()->getId());
            } else {
                $paginator = $this->getContactsByIds($message->getContactIds());
            }

            $total = $paginator->count();
            $position = 0;
            $contactIterator = $paginator->getQuery()->toIterable();

            while ($contactIterator->valid()) {
                /** @var \Src\Entity\Contact $contact */
                $contact = $contactIterator->current();
                $contact->setQueueLastComputed($queueLastComputed);

                $entities[] = $contact;

                // Вычисляю позицию в очереди...
                $this->queueStrategyCompute->compute($contact);

                if ((++$i % $batchSize) === 0) {
                    $this->entityManager->flush(); // Фиксирую изменения.
                    $this->entityManager->clear();

                    // Уничтожаю обработанные объекты.
                    foreach ($entities as $key => $contact) {
                        unset($entities[$key]);
                    }

                    gc_collect_cycles();
                }

                if ($user->isOnline()) {
                    // Отправить клиенту информацию о процессе если он онлайн.
                    $this->progress($position++, $total, $message->getUserId());
                }

                $contactIterator->next();
            }

            $this->entityManager->flush(); // Фиксирую изменения.
            $this->entityManager->clear();

            if ($user->isOnline()) {
                $this->SSENotification->emit("queue-compute-process", [
                    "message" => "$position / $total",
                    "status" => "success",
                    "total" => $total,
                    "position" => $position,
                    "percent" => 100,
                ], $message->getUserId());
            }
        } catch (Exception $exception) {
            $this->logger->critical($exception->getMessage(), [
                "code" => $exception->getCode(),
                "file" => $exception->getFile(),
                "line" => $exception->getLine()
            ]);

            $message_error = "Процесс вычисления очереди завершился неудачей";

            $this->SSENotification->emit("queue-compute-process", [
                "message" => $message_error,
                "status" => "failure"
            ], $message->getUserId());

            throw new UnrecoverableMessageHandlingException($message_error);
        }
    }

    /**
     *
     *
     * @param int    $owner_id   Идентификатор пользователя.
     * @param int    $project_id Идентификатор проекта.
     * @param string $ago        Глубина выборки данных.
     *
     * @return \Doctrine\ORM\Tools\Pagination\Paginator
     */
    private function getContacts(int $owner_id, int $project_id, string $ago = "1 month"): Paginator
    {
        $dateTimeFrom = (new DateTime())
            ->sub(DateInterval::createFromDateString($ago))
            ->setTime(0, 0);
        $dateTimeTo = (new DateTime())
            ->setTime(23, 59, 59);

        $qb = $this->entityManager->createQueryBuilder();
        $qb = $qb
            ->select("c")
            ->from(Entity\Contact::class, "c")
            ->leftJoin("c.queue", "c_queue")
            ->andWhere("(c.created_at BETWEEN :created_at_from AND :created_at_to OR c_queue.contact = c.id)")
            ->setParameter("created_at_from", $dateTimeFrom)
            ->setParameter("created_at_to", $dateTimeTo);

        $qb = $qb->andWhere("c.owner = :owner_id")
            ->setParameter("owner_id", $owner_id);

        $qb = $qb->andWhere("c.project = :project_id")
            ->setParameter("project_id", $project_id);

        return (new Paginator($qb->getQuery()))
            ->setUseOutputWalkers(false);
    }

    /**
     * @param array $ids
     *
     * @return \Doctrine\ORM\Tools\Pagination\Paginator
     */
    private function getContactsByIds(array $ids): Paginator
    {

        $qb = $this->entityManager->createQueryBuilder();
        $qb = $qb
            ->select("c")
            ->from(Entity\Contact::class, "c");

        $qb = $qb->andWhere($qb->expr()->in("c.id", ":ids"))
            ->setParameter("ids", $ids);

        return (new Paginator($qb->getQuery()));
    }

    /**
     * @param int   $position
     * @param int   $total
     * @param int   $user_id
     * @param float $minSecondsBetweenSend
     */
    private function progress(int $position, int $total, int $user_id, float $minSecondsBetweenSend = 1.0)
    {
        if ($position == $total){
            $this->sendProgress($position, $total, 100, $user_id);
            return;
        }

        $percent = round(($position * 100) / $total);
        $timeInterval = round((microtime(true) - $this->lastWriteTime));
        if ($timeInterval > $minSecondsBetweenSend) {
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
        $this->SSENotification->emit("queue-compute-process", [
            "message" => "$position / $total",
            "status" => "progress",
            "total" => $total,
            "position" => $position,
            "percent" => $percent,
        ], $user_id);
    }
}