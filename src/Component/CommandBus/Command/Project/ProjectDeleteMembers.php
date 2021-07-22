<?php

namespace Src\Component\CommandBus\Command\Project;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity\ContactIntegration;
use Src\Entity\Project;
use Src\Entity\User;
use Src\Exception\Http\NotFoundException;
use Src\Repository\ContactIntegrationRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Исключить одного и более участников из проекта.
 *
 * ProjectDeleteMembers
 */
class ProjectDeleteMembers extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     *
     * @param InputInterface $input
     *
     * @return JsonResponse
     * @throws NotFoundException
     */
    public function handle(InputInterface $input): JsonResponse
    {
        $projectRepository =  $this->getEntityManager()->getRepository(Project::class);
        $userRepository =  $this->getEntityManager()->getRepository(User::class);
        $contactIntegrationRepository =  $this->getEntityManager()->getRepository(ContactIntegrationRepository::class);

        $project = $projectRepository->find($input->getParameter("project_id"));

        if (!$project instanceof Project) {
            throw new NotFoundException("Project deleted or locked.", "project_deleted_or_locked");
        }

        $members = $userRepository->findBy([
            "id" => $input->getParameter("user_ids")
        ]);

        // Удаление ассоциаций.
        foreach ($members as $member) {
            // Отключаю текущий проект пользователя.
            $member->setProject(null);
            // Отменяю членство.
            $project->getMembers()->removeElement($member);

            // Удаление параметра интеграции если есть.
            $contactIntegration = $contactIntegrationRepository->findOneBy([
                "user" => $member->getId(),
                "project" => $project->getId()
            ]);

            if ($contactIntegration instanceof ContactIntegration) {
                $contactIntegration->setDeleted(true);
            }
            // Удаление параметра интеграции если есть.
        }

        if ($project->getMembers()->isDirty()) {
            $this->getEntityManager()->flush();
        }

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

                    "user_ids" => [
                        new Assert\NotBlank(),
                        new Assert\Type(["type" => "array"]),
                        new Assert\Length(["min" => 1, "max" => 100])
                    ]
                ])
            );
    }
}