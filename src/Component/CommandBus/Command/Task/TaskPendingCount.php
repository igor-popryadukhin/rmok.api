<?php

namespace Src\Component\CommandBus\Command\Task;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Src\Repository as Repository;

/**
 * Возвращает количество открытых задач текущего пользователя.
 */
class TaskPendingCount extends AbstractCommand implements CommandBusHandleInterface
{


    /**
     * @return mixed
     */
    public function handle(InputInterface $input)
    {
        /** @var Repository\TaskRepository $taskRepository */
        $taskRepository = $this->getRepository(Entity\Task::class);

        return $this->json([
            "count" => $taskRepository->count([
                "performer" => $this->getUser(),
                "state" => "pending"
            ])
        ]);
    }

}