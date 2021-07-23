<?php

namespace Src\Component\CommandBus\Command\Project;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity\Project;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Создаёт проект.
 *
 * ProjectCreate
 */
class ProjectCreate extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{
    /**
     * @param InputInterface $input
     *
     * @return JsonResponse
     */
    public function handle(InputInterface $input): JsonResponse
    {
        $project = new Project(
            $input->getParameter("name"),
            $this->getUser()->getOrganization()
        );

        $project->setScenario($input->getParameter("scenario"));

        $this->getEntityManager()->persist($project);
        $this->getEntityManager()->flush();

        return $this->json([
            "id" => $project->getId()
        ], Response::HTTP_CREATED);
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
    }
}