<?php

namespace Src\Component\CommandBus\Command\Project;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\NotFoundException;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Возвращает список участников проекта.
 *
 * ProjectGetMembers
 */
class ProjectGetMembers extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     *
     * @param InputInterface                                   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Src\Exception\Http\NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $project = $this->getRepository(Entity\Project::class)
            ->find($input->getParameter("project_id"));

        if (!$project instanceof Entity\Project) {
            throw new NotFoundException("The project was not found.");
        }

        $output->write($project->getMembers());
    }

    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
     *
     * @param InputInterface $input
     *
     * @return void
     * @throws \Src\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "project_id" => [
                        new Assert\NotBlank(),
                        new Assert\Positive()
                    ],
                    "offset" => [
                        new Assert\PositiveOrZero()
                    ],
                    "count" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}