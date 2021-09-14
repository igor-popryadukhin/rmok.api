<?php

namespace Src\Component\CommandBus\Command\Task;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\NotFoundException;
use Src\Repository as Repository;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Устанавливает статус задаче.
 */
class TaskSetState extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
{
    use ComputePendingCountTrait;

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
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