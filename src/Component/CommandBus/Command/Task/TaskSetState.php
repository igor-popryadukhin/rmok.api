<?php

namespace Src\Component\CommandBus\Command\Task;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\NotFoundException;
use Src\Repository as Repository;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Устанавливает статус задаче.
 */
class TaskSetState extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{


    /**
     * @return mixed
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

        return $this->json([
            "message" => "Successfully"
        ]);
    }

    /**
     * @param InputInterface $input
     *
     * @return ConstraintViolationListInterface
     */
    public function validate(InputInterface $input)
    {
        return $this->validator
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
    }
}