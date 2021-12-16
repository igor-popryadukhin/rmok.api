<?php


namespace App\MessageHandler;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity as Entity;
use App\Message\DeleteContacts;
use App\Service\SSEPublisherService;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Class DeleteContactsHandler
 * Удаление контактов.
 *
 * @package App\MessageHandler
 */
final class DeleteContactsHandler implements MessageHandlerInterface
{

    private EntityManagerInterface $entityManager;
    private SSEPublisherService $SSEPublisher;
    private DateTime $deletedAT;
    private MessageBusInterface $messageBus;
    private $lastWriteTime;

    /**
     * @param \Doctrine\ORM\EntityManagerInterface             $entityManager
     * @param \App\Service\SSEPublisherService                 $SSEPublisher
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        SSEPublisherService    $SSEPublisher,
        MessageBusInterface    $messageBus
    )
    {
        $this->deletedAT = new DateTime();
        $this->entityManager = $entityManager;
        $this->SSEPublisher = $SSEPublisher;
        $this->messageBus = $messageBus;
        $this->lastWriteTime = microtime(true);
    }

    /**
     * @param \App\Message\DeleteContacts $message
     */
    public function __invoke(DeleteContacts $message)
    {
        $owner = $this->entityManager
            ->getRepository(Entity\User::class)
            ->find($message->getUserId());

        $paginator = $this->entityManager
            ->getRepository(Entity\Contact::class)
            ->findContacts($message->getParams());

        $total = $paginator->count();
        $iterator = $paginator->getQuery()->toIterable();

        $position = 0;
        $contactIds = [];
        while ($iterator->valid()) {
            /** @var \App\DTO\ContactItemDTO $item */
            $item = $iterator->current();

            $contactIds[] = $item->getId();

            if (count($contactIds) >= 50) {
                $this->contactDeleteByIds($contactIds);
                $contactIds = [];
            }

            $this->progress(++$position, $total, $owner->getId());

            $iterator->next();
            unset($item);
        }

        if (count($contactIds) >= 0) {
            $this->contactDeleteByIds($contactIds);
        }

        $this->SSEPublisher->emit("contacts-delete-process", [
            "message" => "Все контакты удалены.",
            "status" => "success",
        ], $owner->getId());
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
        $this->SSEPublisher->emit("contacts-delete-process", [
            "message" => "$position / $total",
            "status" => "progress",
            "total" => $total,
            "position" => $position,
            "percent" => $percent,
        ], $user_id);
    }

    /**
     * @param array $ids
     *
     * @return void
     */
    private function contactDeleteByIds(array $ids)
    {
        $this->entityManager->getRepository(Entity\Contact::class)
            ->createQueryBuilder("c")
            ->update()
            ->set("c.deleted_at", ":deleted_at")
            ->andWhere("c.id IN(:ids)")
            ->getQuery()
            ->execute([
                "ids" => $ids,
                "deleted_at" => $this->deletedAT
            ]);
    }
}
