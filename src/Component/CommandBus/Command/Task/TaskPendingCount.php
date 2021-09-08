<?php

namespace Src\Component\CommandBus\Command\Task;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Repository as Repository;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Возвращает количество открытых задач текущего пользователя.
 */
class TaskPendingCount extends AbstractCommand implements
    CommandBusHandleInterface,
    CommandBusValidator
{

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return mixed|void
     * @throws \Src\Exception\Http\BadRequestException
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
     * @param \Src\Component\CommandBus\Input\InputInterface   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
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