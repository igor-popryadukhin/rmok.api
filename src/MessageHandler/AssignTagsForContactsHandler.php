<?php

namespace Src\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use Src\Entity as Entity;
use Src\Message\AssignTagsForContacts;
use Src\Message\SystemNotification;
use Src\Service\SSENotification;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DispatchAfterCurrentBusStamp;

/**
 * Назначение тегов контактам.
 */
final class AssignTagsForContactsHandler implements MessageHandlerInterface
{
    use DisableEntityListeners;

    private EntityManagerInterface $entityManager;
    private MessageBusInterface $messageBus;
    private SSENotification $SSENotification;
    private $lastWriteTime = 0;

    /**
     * @param EntityManagerInterface                           $entityManager
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     * @param \Src\Service\SSENotification                     $SSENotification
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        MessageBusInterface    $messageBus,
        SSENotification        $SSENotification
    )
    {
        $this->entityManager = $entityManager;
        $this->messageBus = $messageBus;
        $this->SSENotification = $SSENotification;
    }

    /**
     * @throws \Exception
     */
    public function __invoke(AssignTagsForContacts $message)
    {
        $this->disableEntityListeners($this->entityManager, Entity\Contact::class);

        if ($this->entityManager->getFilters()->has("user_is_deleted")) {
            if ($this->entityManager->getFilters()->isEnabled("user_is_deleted")) {
                $this->entityManager->getFilters()->disable("user_is_deleted");
            }
        }

        $owner = $this->entityManager
            ->getRepository(Entity\User::class)
            ->find($message->getUserId());

        $params = $message->getParams();

        $tags = $this->getTags($message->getTagIds());

        if (key_exists("ids", $params)) {
            $this->assignTags($params["ids"], $tags);
            $this->SSENotification->emit("contacts-assign-tags-process", [
                "message" => "Все теги присвоены.",
                "status" => "success",
            ], $owner->getId());
            return;
        }

        $paginator = $this->entityManager
            ->getRepository(Entity\Contact::class)
            ->findContacts($params);

        $total = $paginator->count();
        $iterator = $paginator->getQuery()->toIterable();
        $position = 0;
        $contactIds = [];

        while ($iterator->valid()) {
            /** @var \Src\DTO\ContactItemDTO $item */
            $item = $iterator->current();

            $contactIds[] = $item->getId();

            if (count($contactIds) >= 50) {
                $this->assignTags($contactIds, $tags);
                $contactIds = [];
            }

            $this->progress(++$position, $total, $owner->getId());

            $iterator->next();
            unset($item);
        }

        if (count($contactIds) >= 0) {
            $this->assignTags($contactIds, $tags);
        }

        $this->SSENotification->emit("contacts-assign-tags-process", [
            "message" => "Все теги присвоены.",
            "status" => "success",
        ], $owner->getId());


        $tagNames = [];
        foreach ($tags as $tag) {
            $tagNames[] = $tag->getName();
        }
        if (count($tagNames) > 1) {
            $text = sprintf("Теги [%s] присвоены.", join(", ", $tagNames));
        } else {
            $text = sprintf("Тег [%s] присвоен.", join(", ", $tagNames));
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
     * @param int $position
     * @param int $total
     * @param int $user_id
     */
    private function progress(int $position, int $total, int $user_id)
    {
        if ($total == 0) {
            $this->sendProgress($position, 0, 0, $user_id);
            return;
        }

        if ($position == $total){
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
        $this->SSENotification->emit("contacts-assign-tags-process", [
            "message" => "$position / $total",
            "status" => "progress",
            "total" => $total,
            "position" => $position,
            "percent" => $percent,
        ], $user_id);
    }

    private function assignTags(array $contactIds, array $tags)
    {
        $this->entityManager->getConnection()->beginTransaction();
        $this->entityManager->getConnection()->setAutoCommit(false);

        $contacts = $this->entityManager
            ->getRepository(Entity\Contact::class)
            ->findBy(["id" => $contactIds]);

        foreach ($contacts as $contact) {
            $contact->getTags()->clear();

            foreach ($tags as $tag) {
                $contact->getTags()->add($tag);
            }
        }

        $this->entityManager->getConnection()->commit();
        $this->entityManager->flush();
        $this->entityManager->getConnection()->setAutoCommit(true);

        foreach ($contacts as $key => $item) {
            unset($contacts[$key]);
        }
    }

}