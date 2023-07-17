<?php

namespace App\Component\CommandBus\Command\Task;

use App\Component\CommandBus;
use App\Entity;
use App\Repository;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Возвращает количество открытых задач текущего пользователя.
 */
class TaskPendingCount extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'owner_id' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        /** @var Repository\TaskRepository $taskRepository */
        $taskRepository = $this->getRepository(Entity\Task::class);

        $criteria = [
            'state' => 'pending',
        ];

        if ($input->hasParameter('owner_id')) {
            $criteria['owner'] = $input->getParameter('owner_id');
        }

        $output->write($taskRepository->count($criteria));
    }
}
