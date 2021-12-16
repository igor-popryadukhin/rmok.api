<?php

namespace App\Component\CommandBus\Command\Project;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity\ContactIntegration;
use App\Entity\Project;
use App\Entity\User;
use App\Exception\Http\BadRequestException;
use App\Exception\Http\NotFoundException;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Добавить одного и более участников в проект.
 *
 * ProjectGetMembers
 */
class ProjectAddMembers extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     *
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \App\Exception\Http\BadRequestException
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $projectRepository = $this->getEntityManager()->getRepository(Project::class);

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
    }


    /**
     * @param InputInterface $input
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "project_id" => [
                        new Assert\NotBlank(),
                        new Assert\Positive()
                    ],

                    "user_ids" => [
                        new Assert\NotBlank(),
                        new Assert\Type(["type" => "array"])
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}