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
use Src\Exception\Http\InternalServerError;
use Src\Exception\Http\NotFoundException;
use Src\Message\ContactComputeQueue;
use Src\Validator\Constraints\Unixtime;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Создаёт задачу.
 */
class TaskCreate extends AbstractCommand implements
    CommandBusHandleInterface,
    CommandBusValidator
{
    use ComputePendingCountTrait;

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
     * @throws \Src\Exception\Http\InternalServerError
     * @throws \Src\Exception\Http\NotFoundException*@throws \Exception
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $contact = null;
        if ($input->hasParameter("contact_id")) {
            $contact = $this->getRepository(Entity\Contact::class)
                ->find($input->getParameter("contact_id"));

            if (!$contact instanceof Entity\Contact) {
                throw new InternalServerError("Contact unavailable");
            }
        }

        // Если не передать performer_id, то задача будет создана для текущего пользователя
        if ($input->hasParameter("performer_id")) {
            $performer = $this->getRepository(Entity\User::class)
                ->find($input->getParameter("performer_id"));

            if (!$performer instanceof Entity\User) {
                throw new NotFoundException("Performer not found", "performer_not_found");
            }
        } else if ($contact instanceof Entity\Contact) {
            // Исполнитель
            $performer = $contact->getOwner();
        }else {
            $performer = $this->getUser();
        }

        $task = new Entity\Task(
            $performer,         // Исполнитель
            $this->getUser()    // Автор
        );

        $plannedFor = new DateTime("now", $performer->getTimezone());
        $plannedFor->setTimestamp($input->getParameter("planned_for"));
        $task->setPlannedFor($plannedFor);

        $task->setDescription($this->purifier->purify($input->getParameter("description", "")));
        $task->setType($input->getParameter("type", "task"));
        $task->setContact($contact);
        $task->setProject($contact->getProject());

        $this->getEntityManager()->persist($task);
        $this->getEntityManager()->flush();

        // Вычисляет количество открытых задач и записывает значение
        $this->compute($task);

        $this->getEntityManager()->flush();

        // Вычисляю позицию в очереди.
        if ($task->getContact() instanceof Entity\Contact) {
            $message = new ContactComputeQueue($task->getContact()->getOwner()->getId());
            $message->setContactIds([$task->getContact()->getId()]);
            $this->messageBus->dispatch($message);
        }

        $output->write([
            "id" => $task->getId()
        ]);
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
                        "planned_for" => [
                            new Unixtime()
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