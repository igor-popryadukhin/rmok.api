<?php

namespace App\MessageHandler;

use App\DBAL\TaskStateType;
use App\Entity;
use App\Message\CreateNewTask;
use App\Service\QueueStrategyCompute;
use App\Service\SSEPublisherService;
use DateInterval;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

class CreateNewTaskHandler implements MessageHandlerInterface
{
    private EntityManagerInterface $entityManager;
    private SSEPublisherService $SSEPublisher;
    private QueueStrategyCompute $queueStrategyCompute;

    public function __construct(
        EntityManagerInterface $entityManager,
        SSEPublisherService $SSEPublisher,
        QueueStrategyCompute $queueStrategyCompute
    ) {
        $this->entityManager = $entityManager;
        $this->SSEPublisher = $SSEPublisher;
        $this->queueStrategyCompute = $queueStrategyCompute;
    }

    /**
     * @throws \Exception
     */
    public function __invoke(CreateNewTask $message)
    {
        $contactRepository = $this->entityManager->getRepository(Entity\Contact::class);

        $contact = $contactRepository->find($message->getContactId());

        if (!$contact instanceof Entity\Contact) {
            throw new Exception('Contact not found');
        }

        $originator = $this->entityManager->getRepository(Entity\User::class)->find($message->getOriginator());

        if (!$originator instanceof Entity\User) {
            throw new Exception('Originator unavailable');
        }

        $data = $message->getData();

        $task = new Entity\Task(
            $contact->getOwner(),
            $originator
        );
        $task->setType($data['type']);
        $task->setDescription($data['description']);
        $task->setContact($contact);
        $task->setOrganization($contact->getOrganization());
        $task->setProject($contact->getProject());
        $task->setState(TaskStateType::PENDING);

        if ('day' === $data['unit']) {
            $dts = sprintf('P%sD', $data['value']);
        } elseif ('hour' === $data['unit']) {
            $dts = sprintf('PT%sH', $data['value']);
        } elseif ('minute' === $data['unit']) {
            $dts = sprintf('PT%sS', $data['value'] * 60);
        } elseif ('second' === $data['unit']) {
            $dts = sprintf('PT%sS', $data['value']);
        } else {
            $dts = sprintf('P%sH', 1);
        }

        $plannedFor = new DateTime('now');
        $plannedFor->add(new DateInterval($dts));
        $task->setPlannedFor($plannedFor);

        $this->entityManager->persist($task);
        $this->entityManager->flush();

        if ($task->getContact() instanceof Entity\Contact) {
            $this->queueStrategyCompute->compute($task->getContact());
            $this->entityManager->flush();
        }
    }
}
