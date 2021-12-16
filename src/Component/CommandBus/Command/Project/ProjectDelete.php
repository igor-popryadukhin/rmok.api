<?php

namespace App\Component\CommandBus\Command\Project;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity\Project;
use App\Exception\Http\NotFoundException;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Удаляет проект.
 *
 * ProjectDelete
 */
class ProjectDelete extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $projectRepository =  $this->getEntityManager()->getRepository(Project::class);

        $project = $projectRepository->find($input->getParameter("project_id"));

        if (!$project instanceof Project) {
            throw new NotFoundException("Project not found");
        }

        $project->setDeleted(true);

        $this->getEntityManager()->flush();
    }

    /**
     *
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
                    "project_id" => [
                        new Assert\NotBlank(),
                        new Assert\Positive()
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}