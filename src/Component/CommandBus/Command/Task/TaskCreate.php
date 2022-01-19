<?php

namespace App\Component\CommandBus\Command\Task;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http\InternalServerError;
use App\Exception\Http\NotFoundException;
use App\Service\SSEPublisherService;
use HTMLPurifier;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Создаёт задачу.
 */
class TaskCreate extends AbstractCommand implements
    CommandBusHandleInterface,
    CommandBusValidator
{
    use ComputePendingCountTrait;

    /**
     * @param \HTMLPurifier                    $purifier
     * @param \App\Service\SSEPublisherService $SSEPublisherServices
     */
    public function __construct(
        private HTMLPurifier        $purifier,
        private SSEPublisherService $SSEPublisherServices
    )
    {
    }

    /**
     * @param InputInterface $input
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "planned_for" => [
                            new Assert\Required()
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

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \App\Exception\Http\InternalServerError
     * @throws \App\Exception\Http\NotFoundException*@throws \Exception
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
        } else {
            $performer = $this->getUser();
        }

        $task = new Entity\Task(
            $performer,         // Исполнитель
            $this->getUser()    // Автор
        );

        $task->setPlannedFor(new \DateTime($input->getParameter("planned_for")));

        if ($task->getOwner() instanceof Entity\User) {
            $task->setTimezone($task->getOwner()->getTimezone());
        }

        $task->setDescription($this->purifier->purify($input->getParameter("description", "")));
        $task->setType($input->getParameter("type", "task"));
        $task->setContact($contact);
        $task->setProject($contact->getProject());

        $this->getEntityManager()->persist($task);
        $this->getEntityManager()->flush();

        // Вычисляет количество открытых задач и записывает значение
        $this->compute($task);

        $this->getEntityManager()->flush();

        $this->SSEPublisherServices->emit("tasks-changed", [], $task->getOwner()->getId(), true);
        $this->SSEPublisherServices->emit("tasks-changed", [], $task->getAuthor()->getId(), true);

        $output->write([
            "id" => $task->getId()
        ]);
    }

}