<?php

namespace App\Component\CommandBus\Command\Integration;

use App\Component\CommandBus;
use App\Entity;
use App\Entity\ContactIntegration;
use App\Exception\Http\ConflictException;
use App\Exception\Http\UnprocessableEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Добавляет новый параметр интеграции.
 *
 * ContactIntegrationAdd
 */
class ContactIntegrationAdd extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output): void
    {
        $userRepository = $this->getRepository(Entity\User::class);
        $contactIntegrationRepository = $this->getRepository(Entity\ContactIntegration::class);
        $projectRepository = $this->getRepository(Entity\Project::class);

        $project_id = $input->getParameter('project_id');
        $user_id = $input->getParameter('user_id');

        $integration = $contactIntegrationRepository->findOneBy([
            'project' => $project_id,
            'user' => $user_id,
        ]);

        if ($integration instanceof ContactIntegration) {
            throw new ConflictException('Integration already exists.', 'integration_already_exists');
        }

        $userForIntegration = $userRepository->find($user_id);
        $projectForIntegration = $projectRepository->find($project_id);

        if (!$userForIntegration instanceof Entity\User) {
            throw new UnprocessableEntity('User unavailable.');
        }

        if (!$projectForIntegration instanceof Entity\Project) {
            throw new UnprocessableEntity('Project unavailable.');
        }

        if (!$userForIntegration->getProjects()->contains($projectForIntegration)) {
            throw new UnprocessableEntity('Указанный пользователь не является участником данного проекта.');
        }

        $integration = new ContactIntegration(
            user: $userForIntegration,
            project: $projectForIntegration
        );

        $this->getEntityManager()->persist($integration);
        $this->getEntityManager()->flush();

        $output->write([
            'id' => $integration->getId(),
        ]);
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'project_id' => [
                        new Assert\NotBlank(),
                        new Assert\Type('integer'),
                    ],
                    'user_id' => [
                        new Assert\NotBlank(),
                        new Assert\Type('integer'),
                    ],
                ])
            );
    }
}
