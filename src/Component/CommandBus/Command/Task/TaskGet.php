<?php

namespace Src\Component\CommandBus\Command\Task;

use DateInterval;
use DatePeriod;
use DateTime;
use Src\Classes\Helper;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Src\Repository as Repository;

/**
 *
 */
class TaskGet extends AbstractCommand implements CommandBusHandleInterface
{

    /**
     * @return mixed
     */
    public function handle(InputInterface $input)
    {
        /** @var Repository\TaskRepository $taskRepository */
        $taskRepository = $this->getRepository(Entity\Task::class);

        $contact_id = $input->getParameter("contact_id", 0);

        if ($this->getUser()->getProject() instanceof Entity\Project) {
            $project_id = $this->getUser()->getProject()->getId();
        }

        $sorting = [];

        if ($input->hasParameter("sort")) {
            if ($input->getParameter("sort") == "created_asc") {
                $sorting = [
                    "created_at" => "ASC"
                ];
            } else if ($input->getParameter("sort") == "created_desc") {
                $sorting = [
                    "created_at" => "DESC"
                ];
            }

        } else {
            $sorting = [
                "state" => "ASC",
                "planned_for" => "ASC"
            ];
        }

        $sorting["contact"] = "ASC";

        $planned_for = null;

        if ($input->hasParameter("planned_for")) {

            if (preg_match("/(\d+,\d+)|(\d+)/s", $input->getParameter("planned_for"))) {
                $planned_for = Helper::unixtimeToDatePeriod($input->getParameter("planned_for"));
            }

        } else {
            $dateStart = new DateTime();
            $dateEnd = new DateTime();

            $dateStart->sub(new DateInterval("P1M"));
            $dateStart->setTime(0, 0);
            $dateEnd->setTime(23, 59, 59);
            $planned_for = new DatePeriod($dateStart, new DateInterval('P1D'), $dateEnd);
        }

        // $contact_id противоречит $performer_id
        // $contact_id имеет приоритет над $performer_id
        if ($contact_id > 0) {
            $performer_id = 0;
        }

        // Поиск задач...
        $tasks = $taskRepository->findTasks([
                "performer_id" => $input->getParameter("performer_id", 0),
                "planned_for" => $input->getParameter("planned_for", 0),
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

        $tasksNormalized = $this->normalizer->normalize($tasks->getQuery()->getResult(), null, [
            "contact" => [
                "last_status"
            ], "author", "performer"
        ]);

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $tasks->count(),
            ],
            "data" => $tasksNormalized
        ]);
    }

//    /**
//     * @param InputInterface $input
//     *
//     * @return mixed
//     */
//    public function validate(InputInterface $input)
//    {
//        // TODO: Implement validate() method.
//    }
}