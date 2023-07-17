<?php

namespace App\Component\CommandBus\Command\Project;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http as HttpException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ProjectGetById extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'id' => [
                        new Assert\Optional([
                            new Assert\Positive(),
                        ]),
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $project = $this->getRepository(Entity\Project::class)
            ->find($input->getParameter('id'));

        if (!$project instanceof Entity\Project) {
            throw new HttpException\NotFoundException('Project not found');
        }

        $output->write($this->normalize($project));
    }

    private function normalize(Entity\Project $project): array
    {
        $normalized = [
            'id' => $project->getId(),
            'name' => $project->getName(),
            'description' => $project->getDescription(),
            'queue_number' => $project->getQueueNumber(),
            'created_at' => $project->getCreatedAt(),
            'scenario' => $project->getScenario(),
        ];

        $normalized['members'] = $project->getMembers()->map(function (Entity\User $member) {
            return [
                'id' => $member->getId(),
                'full_name' => $member->getFullName(),
                'first_name' => $member->getFirstName(),
                'last_name' => $member->getLastName(),
                'middle_name' => $member->getMiddleName(),
                'userpic' => $member->getUserpic(),
            ];
        });

        $normalized['statuses'] = $project->getStatuses()
            ->map(function (Entity\StatusGroup $statusGroup) {
                return [
                    'id' => $statusGroup->getId(),
                    'name' => $statusGroup->getName(),
                    'color' => $statusGroup->getColor(),
                    'children' => $statusGroup->getStatuses()->map(function (Entity\Status $status) {
                        return [
                            'id' => $status->getId(),
                            'name' => $status->getName(),
                            'color' => $status->getGroup()->getColor(),
                        ];
                    })->toArray(),
                ];
            })->toArray();

        return $normalized;
    }
}
