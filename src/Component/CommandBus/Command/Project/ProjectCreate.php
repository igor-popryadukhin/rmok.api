<?php

namespace Src\Component\CommandBus\Command\Project;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity\Project;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Создаёт проект.
 *
 * ProjectCreate
 */
class ProjectCreate extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{
    /**
     * @param InputInterface                                   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $project = new Project(
            $input->getParameter("name"),
            $this->getUser()->getOrganization()
        );

        $project->setScenario($input->getParameter("scenario"));

        $this->getEntityManager()->persist($project);
        $this->getEntityManager()->flush();

        $output->write([
            "id" => $project->getId()
        ]);


    }

    /**
     * @param InputInterface $input
     *
     * @throws \Src\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "name" => [
                        new Assert\NotBlank(),
                        new Assert\Length(["min" => 1, "max" => 50])
                    ],

                    "scenario" => [
                        new Assert\Optional([
                            new Assert\Type(["type" => "string"])
                        ])
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}