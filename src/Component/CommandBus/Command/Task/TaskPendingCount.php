<?php

namespace App\Component\CommandBus\Command\Task;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Repository as Repository;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Возвращает количество открытых задач текущего пользователя.
 */
class TaskPendingCount extends AbstractCommand implements
    CommandBusHandleInterface,
    CommandBusValidator
{

    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return mixed|void
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "owner_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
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
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var Repository\TaskRepository $taskRepository */
        $taskRepository = $this->getRepository(Entity\Task::class);

        $criteria = [
            "state" => "pending"
        ];

        if ($input->hasParameter("owner_id")) {
            $criteria["owner"] = $input->getParameter("owner_id");
        }

        $output->write($taskRepository->count($criteria));
    }


}