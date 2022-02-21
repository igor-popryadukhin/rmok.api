<?php

namespace App\Component\CommandBus\Command\Project;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Service as Service;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Редактирует проект.
 *
 * ProjectEdit
 */
class ProjectEdit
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
                        new Assert\NotBlank(),
                        new Assert\Positive()
                    ],

                    "name" => [
                        new Assert\Optional([
                            new Assert\Length(["min" => 1, "max" => 50])
                        ])
                    ],

                    "description" => [
                        new Assert\Optional([])
                    ],

                    "scenario" => [
                        new Assert\Optional([
                            new Assert\Type(["type" => "string"])
                        ])
                    ],

                    "queue_number" => [
                        new Assert\Optional([
                            new Assert\Type(["type" => "string"])
                        ])
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $projectRepository = $this->getEntityManager()->getRepository(Entity\Project::class);

        $project = $projectRepository->find($input->getParameter("project_id"));

        $project->setName($input->getParameter("name", $project->getName()));
        $project->setDescription($input->getParameter("description", $project->getDescription()));
        $project->setScenario($input->getParameter("scenario", $project->getScenario()));

        if ($input->hasParameter("queue_number")) {
            $this->PHPAMIClientService->open();

            $newQueueNumber = $input->getParameter("queue_number");
            $oldQueueNumber = $project->getQueueNumber();

            if ($newQueueNumber !== $oldQueueNumber) {

                // Если queue_number == "" то нужно установить null что бы не нарваться на ограничение ключа UNIQ
                if (empty($input->getParameter("queue_number"))) {
                    $project->setQueueNumber(null);
                } else {
                    $project->setQueueNumber($input->getParameter("queue_number"));
                }

                $project->getMembers()
                    ->forAll(function ($index, Entity\User $member) use ($newQueueNumber, $oldQueueNumber) {

                        // Удаляю из старой очереди
                        if ($oldQueueNumber && !is_null($member->getPbxConfig())) {
                            $this->PHPAMIClientService->removeFromQueue(
                                queue: $oldQueueNumber,
                                interface: sprintf("PJSIP/%s", $member->getPbxConfig()->getLogin())
                            );
                        }

                        if ($newQueueNumber && !is_null($member->getPbxConfig())) {
                            // Добавляю в новую очередь
                            $this->PHPAMIClientService->addToQueue(
                                queue: $newQueueNumber,
                                interface: sprintf("PJSIP/%s", $member->getPbxConfig()->getLogin()),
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