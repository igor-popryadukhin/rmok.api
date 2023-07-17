<?php

namespace App\Component\CommandBus\Command\Project;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http;
use App\Service;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Исключить одного и более участников из проекта.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ProjectDeleteMembers extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function __construct(
        private Service\PHPAMIClientService $PHPAMIClientService
    ) {
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'project_id' => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],

                        'user_ids' => [
                            new Assert\Required(),
                            new Assert\Type('array'),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $projectRepository = $this->getEntityManager()->getRepository(Entity\Project::class);
        $userRepository = $this->getEntityManager()->getRepository(Entity\User::class);
        $contactIntegrationRepository = $this->getEntityManager()->getRepository(Entity\ContactIntegration::class);

        $project = $projectRepository->find($input->getParameter('project_id'));

        if (!$project instanceof Entity\Project) {
            throw new Http\NotFoundException('Project deleted or locked.', 'project_deleted_or_locked');
        }

        $members = $userRepository->findBy([
            'id' => $input->getParameter('user_ids'),
        ]);

        if (!$this->PHPAMIClientService->isOpen()) {
            $this->PHPAMIClientService->open();
        }

        // Удаление ассоциаций.
        foreach ($members as $member) {
            // Отключаю текущий проект пользователя.
            $member->setProject(null);
            // Отменяю членство.
            $project->getMembers()->removeElement($member);

            // Удаление параметра интеграции если есть.
            $contactIntegration = $contactIntegrationRepository->findOneBy([
                'user' => $member->getId(),
                'project' => $project->getId(),
            ]);

            if ($contactIntegration instanceof Entity\ContactIntegration) {
                $contactIntegration->setDeleted(true);
            }

            if ($project->getQueueNumber() && !is_null($member->getPbxConfig())) {
                try {
                    // Удаление из очереди
                    $this->PHPAMIClientService->removeFromQueue(
                        queue: $project->getQueueNumber(),
                        interface: sprintf('PJSIP/%s', $member->getPbxConfig()->getLogin())
                    );
                } catch (\Exception $exception) {
                    // TODO: Сообщить о проблеме вызванной при попытке удаления из очереди.
                }
            }
        }

        if ($project->getMembers()->isDirty()) {
            $this->getEntityManager()->flush();
        }
    }
}
