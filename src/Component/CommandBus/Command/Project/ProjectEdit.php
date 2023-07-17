<?php

namespace App\Component\CommandBus\Command\Project;

use App\Component\CommandBus;
use App\Entity;
use App\Service;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Редактирует проект.
 *
 * ProjectEdit
 */
class ProjectEdit extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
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
                        new Assert\NotBlank(),
                        new Assert\Positive(),
                    ],

                    'name' => [
                        new Assert\Optional([
                            new Assert\Length(['min' => 1, 'max' => 50]),
                        ]),
                    ],

                    'description' => [
                        new Assert\Optional([]),
                    ],

                    'scenario' => [
                        new Assert\Optional([
                            new Assert\Type(['type' => 'string']),
                        ]),
                    ],

                    'queue_number' => [
                        new Assert\Optional([
                            new Assert\Type(['type' => 'string']),
                        ]),
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $projectRepository = $this->getEntityManager()->getRepository(Entity\Project::class);

        $project = $projectRepository->find($input->getParameter('project_id'));

        $project->setName($input->getParameter('name', $project->getName()));
        $project->setDescription($input->getParameter('description', $project->getDescription()));
        $project->setScenario($input->getParameter('scenario', $project->getScenario()));

        if ($input->hasParameter('queue_number')) {
            $this->PHPAMIClientService->open();

            $newQueueNumber = $input->getParameter('queue_number');
            $oldQueueNumber = $project->getQueueNumber();

            if ($newQueueNumber !== $oldQueueNumber) {
                // Если queue_number == "" то нужно установить null что бы не нарваться на ограничение ключа UNIQ
                if (empty($input->getParameter('queue_number'))) {
                    $project->setQueueNumber(null);
                } else {
                    $project->setQueueNumber($input->getParameter('queue_number'));
                }

                $project->getMembers()
                    ->forAll(function ($index, Entity\User $member) use ($newQueueNumber, $oldQueueNumber) {
                        // Удаляю из старой очереди
                        if ($oldQueueNumber && !is_null($member->getPbxConfig())) {
                            $this->PHPAMIClientService->removeFromQueue(
                                queue: $oldQueueNumber,
                                interface: sprintf('PJSIP/%s', $member->getPbxConfig()->getLogin())
                            );
                        }

                        if ($newQueueNumber && !is_null($member->getPbxConfig())) {
                            // Добавляю в новую очередь
                            $this->PHPAMIClientService->addToQueue(
                                queue: $newQueueNumber,
                                interface: sprintf('PJSIP/%s', $member->getPbxConfig()->getLogin()),
                                memberName: $member->getLogin()
                            );
                        }

                        return true;
                    });
            }
        }

        $this->getEntityManager()->flush();
    }
}
