<?php

namespace Src\Component\CommandBus\Command\Project;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Поиск проектов.
 *
 * ProjectFind
 */
class ProjectFind extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{
    /**
     * @param InputInterface $input
     *
     * @return JsonResponse
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(InputInterface $input): JsonResponse
    {
        $projects = $this->getRepository(Entity\Project::class)->findProjects([
            "q" => $input->getParameter("q", ""),
            "member_id" => $input->getParameter("member_id", 0),
            "offset" => $input->getParameter("offset", 0),
            "count" => $input->getParameter("count", 100),
        ]);

        $projectsNormalized = $this->normalizer->normalize($projects->getQuery()->getResult(), null, []);

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $projects->count()
            ],
            "data" => $projectsNormalized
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
                    "q" => [
                        new Assert\Optional([
                            new Assert\Type("string")
                        ])
                    ],

                    "member_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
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