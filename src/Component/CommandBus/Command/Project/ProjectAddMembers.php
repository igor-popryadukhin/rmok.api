<?php

namespace App\Component\CommandBus\Command\Project;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http as Http;
use App\Service as Service;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Добавление одного и нескольких участников в проект.
 *
 * ProjectGetMembers
 */
class ProjectAddMembers
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{

    public function __construct(
        private Service\PHPAMIClientService $PHPAMIClientService
    )
    {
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
                        new Assert\Required(),
                        new Assert\Positive()
                    ],

                    "user_ids" => [
                        new Assert\Required(),
                        new Assert\Type(["type" => "array"])
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     *
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \App\Exception\Http\NotFoundException
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $this->PHPAMIClientService->open();

        $project = $this->getEntityManager()->getRepository(Entity\Project::class)
            ->find($input->getParameter("project_id"));

        if (!$project instanceof Entity\Project) {
            throw new Http\NotFoundException("The project was not found.");
        }

        $users = $this->getEntityManager()->getRepository(Entity\User::class)
            ->findBy([
                "id" => $input->getParameter("user_ids", [])
            ]);

        // Отключаю фильтр признака удаления параметров интеграции.
        $this->getEntityManager()->getFilters()->disable("contact_integration_deleted");


        foreach ($users as $user) {
            if (!$project->getMembers()->contains($user)) {
                $project->getMembers()->add($user);
            }

            // Достаю параметр интеграции если есть.
            $contactIntegration = $this->getRepository(Entity\ContactIntegration::class)
                ->findOneBy([
                    "user" => $user->getId(),
                    "project" => $project->getId()
                ]);

            if ($contactIntegration instanceof Entity\ContactIntegration) {
                // Отменяю удаление
                $contactIntegration->setDeleted(false);
            } else {
                // Создание нового параметра интеграции.
                $contactIntegration = new Entity\ContactIntegration();
                $contactIntegration->setUser($user);
                $contactIntegration->setProject($project);

                $this->getEntityManager()->persist($contactIntegration);
            }

            if ($project->getQueueNumber() && !is_null($user->getPbxConfig())) {
                // Добавляю в очередь
                try {
                    $this->PHPAMIClientService->addToQueue(
                        queue: $project->getQueueNumber(),
                        interface: sprintf("PJSIP/%s", $user->getPbxConfig()->getLogin()),
                        memberName: $user->getLogin()
                    );
                } catch (\Exception $exception) {
                    // TODO: Сообщить о проблеме вызванной при попытке удаления из очереди.
                }
            }
        }

        $this->getEntityManager()->flush();
    }
}