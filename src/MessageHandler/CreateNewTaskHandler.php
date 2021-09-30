<?php

namespace Src\MessageHandler;

use DateInterval;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Src\DBAL\TaskStateType;
use Src\Entity as Entity;
use Src\Message\CreateNewTask;
use Src\Service\SSEPublisher;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

/**
 *
 */
class CreateNewTaskHandler implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;
    private SSEPublisher $SSEPublisher;

    /**
     * @param EntityManagerInterface $entityManager
     * @param SSEPublisher           $SSEPublisher
     */
    public function __construct(
        EntityManagerInterface $entityManager,
        SSEPublisher $SSEPublisher
    )
    {
        $this->entityManager = $entityManager;
        $this->SSEPublisher = $SSEPublisher;
    }

    /**
     * @throws \Exception
     */
    public function __invoke(CreateNewTask $message)
    {
        $contactRepository = $this->entityManager->getRepository(Entity\Contact::class);

        $contact = $contactRepository->find($message->getContactId());

        if (!$contact instanceof Entity\Contact) {
            throw new Exception("Contact not found");
        }

        $originator = $this->entityManager->getRepository(Entity\User::class)->find($message->getOriginator());

        if (!$originator instanceof Entity\User) {
            throw new Exception("Originator unavailable");
        }

        $data = $message->getData();

        $task = new Entity\Task(
            $contact->getOwner(),
            $originator
        );
        $task->setType($data["type"]);
        $task->setDescription($data["description"]);
        $task->setContact($contact);
        $task->setOrganization($contact->getOrganization());
        $task->setProject($contact->getProject());
        $task->setState(TaskStateType::PENDING);

        if ($data["unit"] === "day") {
            $dts = sprintf("P%sD", $data["value"]);
        } elseif ($data["unit"] === "hour") {
            $dts = sprintf("PT%sH", $data["value"]);
        } elseif ($data["unit"] === "minute") {
            $dts = sprintf("PT%sS", $data["value"] * 60);
        } elseif ($data["unit"] === "second") {
            $dts = sprintf("PT%sS", $data["value"]);
        } else {
            $dts = sprintf("P%sH", 1);
        }

        $plannedFor = new DateTime("now", $contact->getOwner()->getTimezone());
        $plannedFor->add(new DateInterval($dts));
        $task->setPlannedFor($plannedFor);

        $this->entityManager->persist($task);
        $this->entityManager->flush();
    }

}