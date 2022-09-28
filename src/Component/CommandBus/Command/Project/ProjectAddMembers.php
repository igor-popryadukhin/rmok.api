<?php

namespace App\Component\CommandBus\Command\Project;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http;
use App\Service;
use PHPAMI\Client\PHPAMIClientException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Добавление одного и нескольких участников в проект.
 *
 * ProjectGetMembers
 */
class ProjectAddMembers extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function __construct(
        private Service\PHPAMIClientService $PHPAMIClientService
    ) {
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'project_id' => [
                        new Assert\Required(),
                        new Assert\Positive(),
                    ],

                    'user_ids' => [
                        new Assert\Required(),
                        new Assert\Type(['type' => 'array']),
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $project = $this->getEntityManager()->getRepository(Entity\Project::class)
            ->find($input->getParameter('project_id'));

        if (!$project instanceof Entity\Project) {
            throw new Http\NotFoundException('The project was not found.');
        }

        $users = $this->getEntityManager()->getRepository(Entity\User::class)
            ->findBy([
                'id' => $input->getParameter('user_ids', []),
            ]);

        // Отключаю фильтр признака удаления параметров интеграции.
        $this->getEntityManager()->getFilters()->disable('contact_integration_deleted');

        foreach ($users as $user) {
            if (!$project->getMembers()->contains($user)) {
                $project->getMembers()->add($user);
            }

            // Достаю параметр интеграции если есть.
            $contactIntegration = $this->getRepository(Entity\ContactIntegration::class)
                ->findOneBy([
                    'user' => $user->getId(),
                    'project' => $project->getId(),
                ]);

            if ($contactIntegration instanceof Entity\ContactIntegration) {
                // Отменяю удаление
                $contactIntegration->setDeleted(false);
            } else {
                // Создание нового параметра интеграции.
                $contactIntegration = new Entity\ContactIntegration(
                    user: $user,
                    project: $project
                );

                $this->getEntityManager()->persist($contactIntegration);
            }

            if ($project->getQueueNumber() && !is_null($user->getPbxConfig())) {
                try {
                    $this->PHPAMIClientService->open();
                    $this->PHPAMIClientService->addToQueue(
                        queue: $project->getQueueNumber(),
                        interface: sprintf('PJSIP/%s', $user->getPbxConfig()->getLogin()),
                        memberName: $user->getLogin()
                    );
                } catch (PHPAMIClientException $e) {
                    $this->getLogger()->critical($e->getMessage());
                }
            }
        }

        $this->getEntityManager()->flush();
    }
}
