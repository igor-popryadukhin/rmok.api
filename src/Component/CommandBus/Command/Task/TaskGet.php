<?php

namespace Src\Component\CommandBus\Command\Task;

use Exception;
use Src\Classes\Helper;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Src\Repository as Repository;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 */
class TaskGet extends AbstractCommand implements CommandBusHandleInterface, CommandBusBeforeHandle
{

    /**
     * @param InputInterface $input
     *
     * @return void
     * @throws Exception
     */
    public function beforeHandle(InputInterface $input)
    {
        if ($input->hasParameter("contact_id")) {
            if ($this->getEntityManager()->getFilters()->has("owner")) {
                if ($this->getEntityManager()->getFilters()->isEnabled("owner")) {
                    $this->getEntityManager()->getFilters()->disable("owner");
                }
            }
        }

        if ($input->hasParameter("planned_for")) {
            if (trim(strtolower($input->getParameter("planned_for"))) !== "all") {
                $plannedForPeriod = Helper::unixtimeToDatePeriod($input->getParameter("planned_for"));
                $input->setParameter("planned_for", $plannedForPeriod);
            }
        }
    }

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return mixed
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(InputInterface $input)
    {
        /** @var Repository\TaskRepository $taskRepository */
        $taskRepository = $this->getRepository(Entity\Task::class);

        $sorting = [
            "planned_for" => "ASC"
        ];

        // Поиск задач...
        $tasks = $taskRepository->findTasks([
                "owner_id" => $input->getParameter("owner_id", 0),
                "planned_for" => $input->getParameter("planned_for"),
                "contact_id" => $input->getParameter("contact_id", 0),
                "project_id" => $input->getParameter("project_id", 0),
                "status_id" => $input->getParameter("status_id", 0),
                "state" => $input->getParameter("state", "pending"),
                "sorting" => $sorting,
                "q" => $input->getParameter("q", ""),
                "offset" => $input->getParameter("offset", 0),
                "count" => $input->getParameter("count", 100),
            ]
        );

        $tasksNormalized = $this->normalizer->normalize($tasks->getQuery()->getResult());

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $tasks->count(),
            ],
            "data" => $tasksNormalized
        ]);
    }

    /**
     * @param InputInterface $input
     *
     * @return mixed
     */
    public function validate(InputInterface $input)
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "planned_for" => [
                            new Assert\Optional([
                                new Assert\Regex("/^all|(\d+),(\d+)$/m")
                            ])
                        ],
                        "status_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "contact_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "state" => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    "choices" => ["all", "pending", "done"],
                                    "multiple" => false
                                ])
                            ])
                        ],
                        "offset" => [
                            new Assert\Optional([
                                new Assert\PositiveOrZero()
                            ])
                        ],
                        "count" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ]
                    ]
                ])
            );
    }

}