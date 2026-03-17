<?php

namespace App\Component\CommandBus\Command\Project;

use App\Component\CommandBus;
use App\Entity\Project;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Создаёт проект.
 *
 * ProjectCreate
 */
class ProjectCreate extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output): void
    {
        $project = new Project(
            $input->getParameter('name'),
            $this->getUser()->getOrganization()
        );

        $this->getEntityManager()->persist($project);
        $this->getEntityManager()->flush();

        $output->write([
            'id' => $project->getId(),
        ]);
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'name' => [
                        new Assert\NotBlank(),
                        new Assert\Length(['min' => 1, 'max' => 100]),
                    ],
                ])
            );
    }
}
