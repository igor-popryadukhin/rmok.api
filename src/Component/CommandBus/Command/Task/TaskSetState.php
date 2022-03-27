<?php

namespace App\Component\CommandBus\Command\Task;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http as HttpException;
use App\Repository as Repository;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Устанавливает статус задаче.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class TaskSetState extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
{
    use ComputePendingCountTrait;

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
                        "id" => [
                            new Assert\Required(),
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


        /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     */
    public function beforeHandle(InputInterface $input): void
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
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output): void
    {
        /** @var Repository\TaskRepository $taskRepository */
        $taskRepository = $this->getRepository(Entity\Task::class);

        $task = $taskRepository->find($input->getParameter("id"));

        if (!$task instanceof Entity\Task) {
            throw new HttpException\NotFoundException("Task not found.");
        }

        $task->setState($input->getParameter("state"));

        $this->getEntityManager()->flush();
    }
}