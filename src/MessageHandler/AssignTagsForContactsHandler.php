<?php

namespace Src\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use Src\Entity as Entity;
use Src\Message\AssignTagsForContacts;
use Src\Message\SystemNotification;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DispatchAfterCurrentBusStamp;

/**
 * Назначение тегов контактам.
 */
final class AssignTagsForContactsHandler implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;
    private MessageBusInterface $messageBus;

    /**
     * @param EntityManagerInterface                           $entityManager
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        MessageBusInterface    $messageBus
    )
    {
        $this->entityManager = $entityManager;
        $this->messageBus = $messageBus;
    }

    /**
     * @throws \Exception
     */
    public function __invoke(AssignTagsForContacts $message)
    {
        $this->entityManager->getConfiguration()->setSQLLogger(null);

        // Итератор контактов
        $contactIterator = $this->getContacts($message->getContactIds());

        // Массив тегов для установки
        $tags = $this->getTags($message->getTagIds());

        $batchSize = 10; // Количество итераций для фиксации.
        $i = 0;
        $entities = []; // Для освобождения памяти.

        /**
         * Итерация списка контактов.
         * @var Entity\Contact $contact
         */
        foreach ($contactIterator as $contact) {
            $entities[] = $contact;

            // Очищаю предыдущие связи.
            $contact->getTags()->clear();

            /**
             * Назначаю новые теги.
             * @var Entity\ContactTag $tag
             */
            foreach ($tags as $tag) {
                $contact->getTags()->add($tag);
            }

            if ((++$i % $batchSize) === 0) {
                $this->entityManager->flush(); // Executes all updates.

                // Уничтожаю обработанные объекты.
                foreach ($entities as $key => $item) {
                    unset($entities[$key]);
                }
            }
        }

        $this->entityManager->flush();

        $tagNames = [];
        foreach ($tags as $tag) {
            $tagNames[] = $tag->getName();
        }
        if (count($tagNames) > 1) {
            $text = sprintf("Теги [%s] присвоены.", join(",", $tagNames));
        } else {
            $text = sprintf("Тег %s присвоен.", join(",", $tagNames));
        }

        if ($message->getUserId()) {
            $this->messageBus->dispatch(
                (new Envelope(
                    new SystemNotification($text, $message->getUserId())
                ))->with(new DispatchAfterCurrentBusStamp())
            );
        }
    }

    /**
     * @param array $ids
     *
     * @return int|mixed|string
     */
    private function getTags(array $ids)
    {
        $qb = $this->entityManager
            ->createQueryBuilder();

        return $qb->select("ct")
            ->from(Entity\ContactTag::class, "ct")
            ->where($qb->expr()->in("ct.id", $ids))
            ->getQuery()
            ->getResult();
    }

    /**
     * @param array $ids
     *
     * @return iterable
     */
    private function getContacts(array $ids): iterable
    {
        $qb = $this->entityManager
            ->createQueryBuilder();

        return $qb
            ->select("c")
            ->from(Entity\Contact::class, "c")
            ->where($qb->expr()->in("c.id", $ids))
            ->getQuery()
            ->toIterable();
    }

}