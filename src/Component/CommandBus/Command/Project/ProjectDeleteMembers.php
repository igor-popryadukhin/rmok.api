<?php

namespace Src\Component\CommandBus\Command\Project;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\NotFoundException;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Исключить одного и более участников из проекта.
 *
 * ProjectDeleteMembers
 */
class ProjectDeleteMembers extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     *
     * @param InputInterface                                   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Src\Exception\Http\NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $projectRepository =  $this->getEntityManager()->getRepository(Entity\Project::class);
        $userRepository =  $this->getEntityManager()->getRepository(Entity\User::class);
        $contactIntegrationRepository =  $this->getEntityManager()->getRepository(Entity\ContactIntegration::class);

        $project = $projectRepository->find($input->getParameter("project_id"));

        if (!$project instanceof Entity\Project) {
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

            if ($contactIntegration instanceof Entity\ContactIntegration) {
                $contactIntegration->setDeleted(true);
            }
            // Удаление параметра интеграции если есть.
        }

        if ($project->getMembers()->isDirty()) {
            $this->getEntityManager()->flush();
        }
    }


    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
     *
     * @param InputInterface $input
     *
     * @throws \Src\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations =  $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "project_id" => [
                            new Assert\NotBlank(),
                            new Assert\Positive()
                        ],

                        "user_ids" => [
                            new Assert\NotBlank(),
                            new Assert\Type("array")
                        ]
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}