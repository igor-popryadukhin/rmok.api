<?php

namespace App\Component\CommandBus\Command\Project;

use App\Component\CommandBus;
use App\Entity\Project;
use App\Exception\Http\NotFoundException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Удаляет проект.
 *
 * ProjectDelete
 */
class ProjectDelete extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $projectRepository = $this->getEntityManager()->getRepository(Project::class);

        $project = $projectRepository->find($input->getParameter('project_id'));

        if (!$project instanceof Project) {
            throw new NotFoundException('Project not found');
        }

        $project->setDeleted(true);

        $this->getEntityManager()->flush();
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'project_id' => [
                        new Assert\NotBlank(),
                        new Assert\Positive(),
                    ],
                ])
            );
    }
}
