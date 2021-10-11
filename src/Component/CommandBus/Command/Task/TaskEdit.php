<?php

namespace Src\Component\CommandBus\Command\Task;

use DateTime;
use HTMLPurifier;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\NotFoundException;
use Src\Message\ContactComputeQueue;
use Src\Validator\Constraints\Unixtime;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Редактирует задачу.
 */
class TaskEdit extends AbstractCommand implements
    CommandBusHandleInterface,
    CommandBusValidator
{

    private HTMLPurifier $purifier;
    private MessageBusInterface $messageBus;

    /**
     * @param \HTMLPurifier                                    $purifier
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     */
    public function __construct(
        HTMLPurifier        $purifier,
        MessageBusInterface $messageBus
    )
    {
        $this->purifier = $purifier;
        $this->messageBus = $messageBus;
    }

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Src\Exception\Http\NotFoundException
     * @throws \Exception
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $task = $this->getRepository(Entity\Task::class)->find($input->getParameter("id"));

        if (!$task instanceof Entity\Task) {
            throw new NotFoundException("Task not found");
        }

        $plannedFor = new DateTime("now", $task->getOwner()->getTimezone());
        $plannedFor->setTimestamp($input->getParameter("planned_for"));
        $task->setPlannedFor($plannedFor);

        $task->setDescription($this->purifier->purify($input->getParameter("description", "")));
        $task->setType($input->getParameter("type", "task"));

        // Вычисляю позицию в очереди.
        if ($task->getContact() instanceof Entity\Contact) {
            $message = new ContactComputeQueue($task->getContact()->getOwner()->getId());
            $message->setContactIds([$task->getContact()->getId()]);
            $this->messageBus->dispatch($message);
        }

        $this->getEntityManager()->flush();
    }

    /**
     * @param InputInterface $input
     *
     * @throws \Src\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "id" => [
                            new Assert\Required(),
                            new Assert\Positive()
                        ],
                        "planned_for" => [
                            new Assert\Optional([
                                new Unixtime()
                            ])
                        ],
                        "contact_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "performer_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "type" => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    "choices" => ["call", "task", "meeting", "letter", "other"],
                                    "multiple" => false
                                ])
                            ])
                        ],
                        "description" => [
                            new Assert\Optional()
                        ],
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

}