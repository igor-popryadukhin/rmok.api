<?php

namespace App\Component\CommandBus\Command\Task;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http\NotFoundException;
use App\Message\ContactComputeQueue;
use App\Repository as Repository;
use App\Service\SSEPublisherService;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Устанавливает статус задаче.
 */
class TaskSetState extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
{
    use ComputePendingCountTrait;

    /**
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     * @param \App\Service\SSEPublisherService                 $SSEPublisherServices
     */
    public function __construct(
        private MessageBusInterface $messageBus,
        private SSEPublisherService $SSEPublisherServices
    )
    {}


        /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     */
    public function beforeHandle(InputInterface $input)
    {
        // Отключаю фильтрацию удалённых пользователей системы.
        if ($this->getEntityManager()->getFilters()->has("user_is_deleted")) {
            $this->getEntityManager()->getFilters()->disable("user_is_deleted");
        }

        // Отключаю фильтрацию удалённых проектов.
        if ($this->getEntityManager()->getFilters()->has("project_is_deleted")) {
            $this->getEntityManager()->getFilters()->disable("project_is_deleted");
        }
    }

    /**
     * @throws NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var Repository\TaskRepository $taskRepository */
        $taskRepository = $this->getRepository(Entity\Task::class);

        $task = $taskRepository->find($input->getParameter("task_id"));

        if (!$task instanceof Entity\Task) {
            throw new NotFoundException("Task not found.");
        }

        $task->setState($input->getParameter("state"));

        $this->getEntityManager()->flush();

        // Вычисляет количество открытых задач и записывает значение
        $this->compute($task);

        $this->getEntityManager()->flush();

        $this->SSEPublisherServices->emit("tasks-changed", [], $task->getOwner()->getId(), true);

        // Вычисляю позицию в очереди.
        if ($task->getContact() instanceof Entity\Contact) {
            $message = new ContactComputeQueue($task->getContact()->getOwner()->getId());
            $message->setContactIds([$task->getContact()->getId()]);
            $this->messageBus->dispatch($message);
        }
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
                        "task_id" => [
                            new Assert\NotBlank(),
                            new Assert\Positive()
                        ],
                        "state" => [
                            new Assert\Choice([
                                "choices" => [ "pending", "done" ],
                                "multiple" => false
                            ])
                        ]
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}