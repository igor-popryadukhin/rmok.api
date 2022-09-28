<?php

namespace App\Component\CommandBus\Command\Task;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http as HttpException;
use App\Repository;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Устанавливает статус задаче.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class TaskSetState extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator, CommandBus\CommandBusBeforeHandle
{
    use ComputePendingCountTrait;

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'id' => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],
                        'state' => [
                            new Assert\Choice([
                                'choices' => ['pending', 'done'],
                                'multiple' => false,
                            ]),
                        ],
                    ],
                ])
            );
    }

    public function beforeHandle(CommandBus\Input\InputInterface $input): void
    {
        // Отключаю фильтрацию удалённых пользователей системы.
        if ($this->getEntityManager()->getFilters()->has('user_is_deleted')) {
            $this->getEntityManager()->getFilters()->disable('user_is_deleted');
        }

        // Отключаю фильтрацию удалённых проектов.
        if ($this->getEntityManager()->getFilters()->has('project_is_deleted')) {
            $this->getEntityManager()->getFilters()->disable('project_is_deleted');
        }
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output): void
    {
        /** @var Repository\TaskRepository $taskRepository */
        $taskRepository = $this->getRepository(Entity\Task::class);

        $task = $taskRepository->find($input->getParameter('id'));

        if (!$task instanceof Entity\Task) {
            throw new HttpException\NotFoundException('Task not found.');
        }

        $task->setState($input->getParameter('state'));

        $this->getEntityManager()->flush();
    }
}
