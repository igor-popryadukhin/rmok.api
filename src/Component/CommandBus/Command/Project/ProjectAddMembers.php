<?php

namespace Src\Component\CommandBus\Command\Project;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity\ContactIntegration;
use Src\Entity\Project;
use Src\Entity\User;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\NotFoundException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Добавить одного и более участников проекта.
 *
 * ProjectGetMembers
 */
class ProjectAddMembers extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     *
     * @param InputInterface $input
     *
     * @return JsonResponse
     * @throws BadRequestException
     * @throws NotFoundException
     */
    public function handle(InputInterface $input): JsonResponse
    {
        $projectRepository =  $this->getEntityManager()->getRepository(Project::class);

        $project = $projectRepository->find($input->getParameter("project_id"));

        if (!$project instanceof Project) {
            throw new NotFoundException("The project was not found.");
        }

        $user_ids =  $input->getParameter("user_ids", []);

        if (!is_array($user_ids)) {
            throw new BadRequestException("The request requires an array of identifiers.");
        }

        $userRepository = $this->getEntityManager()->getRepository(User::class);

        $users = $userRepository->findBy([
            "id" => $user_ids
        ]);

        // Отключаю фильтр признака удаления параметров интеграции.
        $this->getEntityManager()->getFilters()->disable("contact_integration_deleted");

        $new_members = [];
        foreach ($users as $user) {
            if (!$project->getMembers()->contains($user)) {
                $new_members[] = [
                    "login" => $user->getId(),
                    "user_name" => join(" ", [$user->getFirstName(), $user->getLastName(), $user->getMiddleName()])
                ];
                $project->getMembers()->add($user);
            }

            $contactIntegrationRepository = $this->getRepository(ContactIntegration::class);
            // Достаю параметр интеграции если есть.
            $contactIntegration = $contactIntegrationRepository->findOneBy([
                "user" => $user->getId(),
                "project" => $project->getId()
            ]);

            if ($contactIntegration instanceof ContactIntegration) {
                // Отменяю удаление
                $contactIntegration->setDeleted(false);
            } else {
                // Создание нового параметра интеграции.
                $contactIntegration = new ContactIntegration();
                $contactIntegration->setUser($user);
                $contactIntegration->setProject($project);
                $contactIntegration->setOrganization($this->getUser()->getOrganization());

                $this->getEntityManager()->persist($contactIntegration);
            }
        }

        $this->getEntityManager()->flush();

        return $this->json([
            "id" => $project->getId()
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