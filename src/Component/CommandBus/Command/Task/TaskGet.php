<?php

namespace App\Component\CommandBus\Command\Task;

use App\Component\CommandBus;
use App\Entity;
use App\Repository;
use App\Service\DateTimeService;
use DateInterval;
use DatePeriod;
use DateTime;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Вернёт список задач.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class TaskGet extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusBeforeHandle
{
    public function __construct(
        private readonly DateTimeService $dateTimeService
    ) {
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'project_id' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                        'planned_for' => [
                            new Assert\Optional(),
                        ],
                        'status_id' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                        'contact_id' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                        'state' => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    'choices' => ['all', 'pending', 'done'],
                                    'multiple' => false,
                                ]),
                            ]),
                        ],
                        'offset' => [
                            new Assert\Optional([
                                new Assert\PositiveOrZero(),
                            ]),
                        ],
                        'count' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                    ],
                ])
            );
    }

    public function beforeHandle(CommandBus\Input\InputInterface $input): void
    {
//        if ($input->hasParameter("contact_id")) {
//            if ($this->getEntityManager()->getFilters()->has("owner")) {
//                if ($this->getEntityManager()->getFilters()->isEnabled("owner")) {
//                    $this->getEntityManager()->getFilters()->disable("owner");
//                }
//            }
//        }

        if ($input->hasParameter('planned_for')) {
            $period = explode('|', $input->getParameter('planned_for'));

            $date1 = DateTime::createFromFormat('Y-m-d', $period[0]);
            $date2 = DateTime::createFromFormat('Y-m-d', $period[1]);

            $date1->setTime(0, 0, 0);
            $date2->setTime(23, 59, 59);

            $input->setParameter(
                'planned_for',
                new DatePeriod(
                    $date1,
                    new DateInterval('P1D'),
                    $date2
                )
            );
        }

        if ($input->hasParameter('state')) {
            if ('all' == $input->getParameter('state')) {
                $input->setParameter('state', null); // null = позволит вернуть все задачи.
            }
        }
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        /** @var Repository\TaskRepository $taskRepository */
        $taskRepository = $this->getRepository(Entity\Task::class);

        $sorting = [
            'planned_for' => 'ASC',
        ];

        // Поиск задач...
        $paginator = $taskRepository->findTasks(
            q: $input->getParameter('q'),
            planned_for: $input->getParameter('planned_for'),
            owner_id: $input->getParameter('owner_id'),
            contact_id: $input->getParameter('contact_id'),
            project_id: $input->getParameter('project_id'),
            status_id: $input->getParameter('status_id', 0),
            state: $input->getParameter('state'),
            offset: $input->getParameter('offset', 0),
            count: $input->getParameter('count', 30),
            sorting: $sorting,
        );

        $output->write([
            'meta' => [
                'count' => $paginator->count(),
            ],
            'data' => array_map(fn ($item) => $this->normalize($item), $paginator->getQuery()->getResult()),
        ]);
    }

    private function normalize(array $item): ?array
    {
        $normalized = [
            'id' => $item['id'],
            'state' => $item['state'],
            'type' => $item['type'],
            'description' => $item['description'],
            'created_at' => $item['created_at'],
            'planned_for' => $item['planned_for'],
        ];

        $normalized['contact'] = null;
        if ($item['contact_id']) {
            $normalized['contact'] = [
                'id' => $item['contact_id'],
                'full_name' => trim(join(' ', [
                    $item['contact_last_name'],
                    $item['contact_first_name'],
                    $item['contact_middle_name'],
                ])),
                'first_name' => $item['contact_first_name'],
                'last_name' => $item['contact_last_name'],
                'middle_name' => $item['contact_middle_name'],
                'status' => null,
            ];

            if ($item['contact_last_status_id']) {
                $normalized['contact']['status'] = [
                    'id' => $item['contact_last_status_id'],
                    'name' => $item['contact_last_status_name'],
                    'color' => $item['contact_last_status_color'],
                ];
            }
        }

        $normalized['owner'] = null;
        if ($item['owner_id']) {
            $normalized['owner'] = [
                'id' => $item['owner_id'],
                'full_name' => trim(join(' ', [
                    $item['owner_last_name'],
                    $item['owner_first_name'],
                    $item['owner_middle_name'],
                ])),
                'first_name' => $item['owner_first_name'],
                'last_name' => $item['owner_last_name'],
                'middle_name' => $item['owner_middle_name'],
            ];
        }

        $normalized['author'] = null;
        if ($item['author_id']) {
            $normalized['author'] = [
                'id' => $item['author_id'],
                'full_name' => trim(join(' ', [
                    $item['author_last_name'],
                    $item['author_first_name'],
                    $item['author_middle_name'],
                ])),
                'first_name' => $item['author_first_name'],
                'last_name' => $item['author_last_name'],
                'middle_name' => $item['author_middle_name'],
            ];
        }

        return $normalized;
    }
}
