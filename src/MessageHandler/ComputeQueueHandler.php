<?php

namespace Src\MessageHandler;

use DateInterval;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Src\Entity as Entity;
use Src\Message\ComputeQueue;
use Src\Service\QueueStrategyCompute;
use Src\Service\SSENotification;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

/**
 *
 */
class ComputeQueueHandler implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;
    private QueueStrategyCompute $queueStrategyCompute;
    private SSENotification $SSENotification;

    /**
     * @param \Doctrine\ORM\EntityManagerInterface $entityManager
     * @param \Src\Service\QueueStrategyCompute    $queueStrategyCompute
     * @param \Src\Service\SSENotification         $SSENotification
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        QueueStrategyCompute   $queueStrategyCompute,
        SSENotification        $SSENotification
    )
    {
        $this->entityManager = $entityManager;
        $this->queueStrategyCompute = $queueStrategyCompute;
        $this->SSENotification = $SSENotification;
    }

    /**
     * @param \Src\Message\ComputeQueue $message
     *
     * @return void
     */
    public function __invoke(ComputeQueue $message)
    {
        $user = $this->entityManager->getRepository(Entity\User::class)->find($message->getUserId());
        date_default_timezone_set($user->getTimezone()->getName());

        $queueLastComputed = new DateTime(); // Время последнего вычисления.
        $batchSize = 100; // Количество итераций для фиксации.
        $i = 0;
        $contactIterator = $this->getContacts($user->getId(), $user->getProject()->getId());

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

            $contactIterator->next();
        }

        $this->entityManager->flush(); // Фиксирую изменения.
        $this->entityManager->clear();

        $this->SSENotification->emit("contacts-queue-computed", [], $message->getUserId());
    }

    /**
     *
     *
     * @param int    $owner_id   Идентификатор пользователя.
     * @param int    $project_id Идентификатор проекта.
     * @param string $ago        Глубина выборки данных.
     *
     * @return iterable
     */
    private function getContacts(int $owner_id, int $project_id, string $ago = "1 month"): iterable
    {
        $dateTimeFrom = (new DateTime())
            ->sub(DateInterval::createFromDateString($ago))
            ->setTime(0, 0);
        $dateTimeTo = (new DateTime())
            ->setTime(23, 59, 59);

        $qb = $this->entityManager->createQueryBuilder();
        $qb = $qb
            ->select("c")
            ->from(Entity\Contact::class, "c");
//            ->andWhere($qb->expr()->between("c.created_at", ":created_at_from", ":created_at_to"))
//            ->setParameter("created_at_from", $dateTimeFrom)
//            ->setParameter("created_at_to", $dateTimeTo);


//        $qb = $qb->andWhere("c.queue_last_computed < :queue_last_computed or c.queue_last_computed is null")
//            ->setParameter("queue_last_computed", (new DateTime())
//                ->sub(DateInterval::createFromDateString("");

        $qb = $qb->andWhere("c.owner = :owner_id")
            ->setParameter("owner_id", $owner_id);

        $qb = $qb->andWhere("c.project = :project_id")
            ->setParameter("project_id", $project_id);

        return $qb->getQuery()->toIterable();
    }
}