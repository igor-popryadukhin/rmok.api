<?php

namespace App\MessageHandler;

use App\Entity as Entity;
use App\Message\AssignTagsForContacts;
use App\Service\SSEPublisherService;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

/**
 * Назначение тегов контактам.
 */
final class AssignTagsForContactsHandler implements MessageHandlerInterface
{
    use DisableEntityListeners;

    /**
     * @param EntityManagerInterface           $entityManager
     * @param \App\Service\SSEPublisherService $ssePublisherService
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private SSEPublisherService    $ssePublisherService
    )
    {}

    /**
     * @throws \Exception
     */
    public function __invoke(AssignTagsForContacts $message)
    {
        try {
            $this->disableEntityListeners($this->entityManager, Entity\Contact::class);

            if ($this->entityManager->getFilters()->has("user_is_deleted")) {
                if ($this->entityManager->getFilters()->isEnabled("user_is_deleted")) {
                    $this->entityManager->getFilters()->disable("user_is_deleted");
                }
            }

            $tags = $this->getTags($message->getTagIds());

            $paginator = $this->entityManager
                ->getRepository(Entity\Contact::class)
                ->findContacts($message->getParams());

            $total = $paginator->count();
            $iterator = $paginator->getQuery()->toIterable();
            $contactIds = [];

            while ($iterator->valid()) {
                /** @var \App\DTO\ContactItemDTO $item */
                $item = $iterator->current();

                $contactIds[] = $item->getId();

                if (count($contactIds) >= 50) {
                    $this->assignTags($contactIds, $tags);
                    $contactIds = [];
                }

                $iterator->next();
                unset($item);
            }

            if (count($contactIds) >= 0) {
                $this->assignTags($contactIds, $tags);
            }

            $this->ssePublisherService->emit("contact-assign-tags", [
                "status" => "successfully",
                "contacts" => $total,
                "tags" => array_map(fn(Entity\ContactTag $e) => $e->getName(), $tags)
            ], $message->getOriginatorId());
        } catch (Exception $exception) {
            $this->ssePublisherService->emit("contact-assign-tags", [
                "status" => "failed",
                "messages" => $exception->getMessage(),
            ], $message->getOriginatorId());
            throw new UnrecoverableMessageHandlingException($exception->getMessage());
        } finally {
            $this->entityManager->clear();
        }
    }

    /**
     * @param array $ids
     *
     * @return float|int|mixed|string
     */
    private function getTags(array $ids): mixed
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
     * @param array $contactIds
     * @param array $tags
     *
     * @return void
     * @throws \Doctrine\DBAL\Exception
     */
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