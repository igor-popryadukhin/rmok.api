<?php

namespace App\Component\CommandBus\Command\Project;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http as HttpException;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ProjectGetById
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{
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
                    "id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $project = $this->getRepository(Entity\Project::class)
            ->find($input->getParameter("id"));

        if (!$project instanceof Entity\Project) {
            throw new HttpException\NotFoundException("Project not found");
        }

        $output->write($this->normalize($project));
    }

    private function normalize(Entity\Project $project)
    {
        $normalized = [
            "id" => $project->getId(),
            "name" => $project->getName(),
            "description" => $project->getDescription(),
            "queue_number" => $project->getQueueNumber(),
            "created_at" => $project->getCreatedAt(),
            "scenario" => $project->getScenario()
        ];

        $normalized["members"] = $project->getMembers()->map(function (Entity\User $member) {
            return [
                "id" => $member->getId(),
                "full_name" => $member->getFullName(),
                "first_name" => $member->getFirstName(),
                "last_name" => $member->getLastName(),
                "middle_name" => $member->getMiddleName(),
                "userpic" => $member->getUserpic()
            ];
        });

        $statuses = $project->getStatuses()
            ->map(function (Entity\Status $sg) {
                return [
                    "id" => $sg->getId(),
                    "name" => $sg->getName(),
                    "actions" => $sg->getActions(),
                    "color" => $sg->getGroup()->getColor(),
                    "group_id" => $sg->getGroup()->getId(),
                    "group_name" => $sg->getGroup()->getName()
                ];
            });

        $new_statuses = [];
        foreach ($statuses as $status) {

            $not_found = true;
            foreach ($new_statuses as $key => $new_status) {
                if ((int)$status["group_id"] == (int)$new_status["id"]) {
                    $new_statuses[$key]["children"][] = [
                        "id" => $status["id"],
                        "name" => $status["name"],
                        "color" => $status["color"],
                        "actions" => $status["actions"]
                    ];
                    $not_found = false;
                    break;
                }
            }

            if ($not_found) {
                $new_statuses[] = [
                    "id" => $status["group_id"],
                    "name" => $status["group_name"],
                    "color" => $status["color"],
                    "children" => [
                        [
                            "id" => $status["id"],
                            "name" => $status["name"],
                            "color" => $status["color"],
                            "actions" => $status["actions"]
                        ]
                    ]
                ];
            }
        }

        $normalized["statuses"] = $new_statuses;

        return $normalized;
    }
}