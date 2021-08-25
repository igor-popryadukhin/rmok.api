<?php

namespace Src\Component\CommandBus\Command\Project;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity\Project;
use Src\Exception\Http\NotFoundException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Удаляет проект.
 *
 * ProjectDelete
 */
class ProjectDelete extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     * @param InputInterface $input
     *
     * @return JsonResponse
     * @throws NotFoundException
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

        return $this->json([
            "message" => "Successfully"
        ]);
    }

    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
     *
     * @param InputInterface $input
     * @return mixed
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
                    ]
                ])
            );
    }
}