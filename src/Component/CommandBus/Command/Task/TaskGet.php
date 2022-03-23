<?php

namespace App\Component\CommandBus\Command\Task;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Repository as Repository;
use App\Service\DateTimeService;
use Exception;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Вернёт список задач.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class TaskGet
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusBeforeHandle
{
    public function __construct(
        private DateTimeService $dateTimeService
    )
    {
    }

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
                        "project_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "planned_for" => [
                            new Assert\Optional()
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

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param InputInterface $input
     *
     * @return void
     * @throws Exception
     */
    public function beforeHandle(InputInterface $input)
    {
//        if ($input->hasParameter("contact_id")) {
//            if ($this->getEntityManager()->getFilters()->has("owner")) {
//                if ($this->getEntityManager()->getFilters()->isEnabled("owner")) {
//                    $this->getEntityManager()->getFilters()->disable("owner");
//                }
//            }
//        }

        if ($input->hasParameter("planned_for")) {
            $period = explode("|", $input->getParameter("planned_for"));

            $date1 = \DateTime::createFromFormat("Y-m-d", $period[0]);
            $date2 = \DateTime::createFromFormat("Y-m-d", $period[1]);

            $date1->setTime(0, 0, 0);
            $date2->setTime(23, 59, 59);

            $input->setParameter(
                "planned_for",
                new \DatePeriod(
                    $date1,
                    new \DateInterval("P1D"),
                    $date2
                )
            );
        }


        if ($input->hasParameter("state")) {
            if ($input->getParameter("state") == "all") {
                $input->setParameter("state", null); // null = позволит вернуть все задачи.
            }
        }
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var Repository\TaskRepository $taskRepository */
        $taskRepository = $this->getRepository(Entity\Task::class);

        $sorting = [
            "planned_for" => "ASC"
        ];

        // Поиск задач...
        $paginator = $taskRepository->findTasks(
            q: $input->getParameter("q", ""),
            planned_for: $input->getParameter("planned_for"),
            owner_id: $input->getParameter("owner_id", 0),
            contact_id: $input->getParameter("contact_id", 0),
            project_id: $input->getParameter("project_id", 0),
            status_id: $input->getParameter("status_id", 0),
            state: $input->getParameter("state"),
            offset: $input->getParameter("offset", 0),
            count: $input->getParameter("count", 30),
            sorting: $sorting,
        );

        $output->write([
            "meta" => [
                "count" => $paginator->count()
            ],
            "data" => array_map(fn ($item) => $this->normalize($item), $paginator->getQuery()->getResult())
        ]);
    }

    /**
     *
     * @param array $item
     *
     * @return array|null
     */
    private function normalize(array $item): ?array
    {
        $normalized = [
            "id" => $item["id"],
            "state" => $item["state"],
            "type" => $item["type"],
            "description" => $item["description"],
            "created_at" => $item["created_at"],
            "planned_for" => $item["planned_for"]
        ];

        $normalized["contact"] = null;
        if ($item["contact_id"]) {
            $normalized["contact"] = [
                "id" => (int)$item["contact_id"],
                "full_name" => trim(join(" ", [
                    $item["contact_last_name"],
                    $item["contact_first_name"],
                    $item["contact_middle_name"]
                ])),
                "first_name" => $item["contact_first_name"],
                "last_name" => $item["contact_last_name"],
                "middle_name" => $item["contact_middle_name"],
                "status" => null
            ];

            if ($item["contact_last_status_id"]) {
                $normalized["contact"]["status"] = [
                    "id" => (int)$item["contact_last_status_id"],
                    "name" => $item["contact_last_status_name"],
                    "color" => $item["contact_last_status_color"],
                ];
            }
        }

        $normalized["owner"] = null;
        if ($item["owner_id"]) {
            $normalized["owner"] = [
                "id" => (int)$item["owner_id"],
                "full_name" => trim(join(" ", [
                    $item["owner_last_name"],
                    $item["owner_first_name"],
                    $item["owner_middle_name"]
                ])),
                "first_name" => $item["owner_first_name"],
                "last_name" => $item["owner_last_name"],
                "middle_name" => $item["owner_middle_name"],
                "last_status" => null
            ];
        }

        return $normalized;
    }

}