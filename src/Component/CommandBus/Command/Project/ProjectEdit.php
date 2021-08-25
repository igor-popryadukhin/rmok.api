<?php

namespace Src\Component\CommandBus\Command\Project;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity\Project;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Редактирует проект.
 *
 * ProjectEdit
 */
class ProjectEdit extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{
    /**
     * @param InputInterface $input
     *
     * @return JsonResponse
     */
    public function handle(InputInterface $input, OutputInterface $output): JsonResponse
    {
        $projectRepository =  $this->getEntityManager()->getRepository(Project::class);

        $project = $projectRepository->find($input->getParameter("project_id"));

        $project->setName($input->getParameter("name", $project->getName()));
        $project->setScenario($input->getParameter("scenario", $project->getScenario()));

        $this->getEntityManager()->flush();

        return $this->json([
            "message" => "Successfully"
        ]);
    }

    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
     *
     * @param InputInterface $input
     * @return ConstraintViolationListInterface
     */
    public function validate(InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "project_id" => [
                        new Assert\NotBlank(),
                        new Assert\Positive()
                    ],
                    "name" => [
                        new Assert\Optional([
                            new Assert\Length(["min" => 1, "max" => 50])
                        ])
                    ],

                    "scenario" => [
                        new Assert\Optional([
                            new Assert\Type(["type" => "string"])
                        ])
                    ]
                ])
            );
    }
}