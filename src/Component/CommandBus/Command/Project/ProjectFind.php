<?php

namespace App\Component\CommandBus\Command\Project;

use App\Component\CommandBus;
use App\Entity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Поиск проектов.
 *
 * ProjectFind
 */
class ProjectFind extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'q' => [
                        new Assert\Optional([
                            new Assert\Type('string'),
                        ]),
                    ],

                    'member_id' => [
                        new Assert\Optional([
                            new Assert\Positive(),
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
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $paginator = $this->getRepository(Entity\Project::class)
            ->findProjects(
                q: $input->getParameter('q'),
                member_id: $input->getParameter('member_id'),
                offset: $input->getParameter('offset', 0),
                count: $input->getParameter('count', 50),
            );
        $output->write([
            'meta' => [
                'count' => $paginator->count(),
            ],
            'data' => array_map(fn ($item) => $this->normalize($item), $paginator->getQuery()->getResult()),
        ]);
    }

    private function normalize(Entity\Project $project): array
    {
        return [
            'id' => $project->getId(),
            'name' => $project->getName(),
            'description' => $project->getDescription(),
            'queue_number' => $project->getQueueNumber(),
            'created_at' => $project->getCreatedAt(),
        ];
    }
}
