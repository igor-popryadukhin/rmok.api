<?php


namespace Src\MessageHandler;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Src\Entity as Entity;
use Src\Message\DeleteContacts;
use Src\Service\SSENotification;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Class DeleteContactsHandler
 * Удаление контактов.
 *
 * @package Src\MessageHandler
 */
final class DeleteContactsHandler implements MessageHandlerInterface
{

    private EntityManagerInterface $entityManager;
    private SSENotification $SSENotification;
    private DateTime $deletedAT;
    private MessageBusInterface $messageBus;
    private $lastWriteTime;

    /**
     * @param \Doctrine\ORM\EntityManagerInterface             $entityManager
     * @param \Src\Service\SSENotification                     $SSENotification
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        SSENotification        $SSENotification,
        MessageBusInterface    $messageBus
    )
    {
        $this->deletedAT = new DateTime();
        $this->entityManager = $entityManager;
        $this->SSENotification = $SSENotification;
        $this->messageBus = $messageBus;
        $this->lastWriteTime = microtime(true);
    }

    /**
     * @param \Src\Message\DeleteContacts $message
     */
    public function __invoke(DeleteContacts $message)
    {
        $owner = $this->entityManager
            ->getRepository(Entity\User::class)
            ->find($message->getUserId());

        $params = $message->getParams();

        if (key_exists("ids", $params)) {
            $this->contactDeleteByIds($params["ids"]);
            $this->SSENotification->emit("contacts-delete-process", [
                "message" => "Все контакты удалены.",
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

        $this->SSENotification->emit("contacts-delete-process", [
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
        $this->SSENotification->emit("contacts-delete-process", [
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
