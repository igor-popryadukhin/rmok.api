<?php

namespace Src\Component\CommandBus\Command\Project;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity\Project;
use Src\Exception\Http\NotFoundException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Возвращает список участников проекта.
 *
 * ProjectGetMembers
 */
class ProjectGetMembers extends AbstractCommand implements CommandBusHandleInterface
{

    /**
     *
     * @param InputInterface $input
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function handle(InputInterface $input): JsonResponse
    {
        $projectRepository =  $this->getEntityManager()->getRepository(Project::class);

        $project = $projectRepository->find($input->getParameter("project_id"));

        if (!$project instanceof Project) {
            throw new NotFoundException("The project was not found.");
        }

        $membersNormalized = $this->normalizer
            ->normalize($project->getMembers()
                ->slice(
                    $input->getParameter("offset", 0),
                    $input->getParameter("count", 100))
                , null, []);

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $project->getMembers()->count()
            ],
            "data" => $membersNormalized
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
                    ],

                    "offset" => [
                        new Assert\Optional([
                            new Assert\PositiveOrZero()
                        ])
                    ],

                    "count" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ]
                ])
            );
    }
}