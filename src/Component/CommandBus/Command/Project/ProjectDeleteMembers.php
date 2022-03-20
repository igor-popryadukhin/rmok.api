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
 * Исключить одного и более участников из проекта.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ProjectDeleteMembers extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{
    public function __construct(
        private Service\PHPAMIClientService $PHPAMIClientService
    )
    {}

    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input): void
    {
        $violations =  $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "project_id" => [
                            new Assert\Required(),
                            new Assert\Positive()
                        ],

                        "user_ids" => [
                            new Assert\Required(),
                            new Assert\Type("array")
                        ]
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
        $projectRepository =  $this->getEntityManager()->getRepository(Entity\Project::class);
        $userRepository =  $this->getEntityManager()->getRepository(Entity\User::class);
        $contactIntegrationRepository =  $this->getEntityManager()->getRepository(Entity\ContactIntegration::class);

        $project = $projectRepository->find($input->getParameter("project_id"));

        if (!$project instanceof Entity\Project) {
            throw new Http\NotFoundException("Project deleted or locked.", "project_deleted_or_locked");
        }

        $members = $userRepository->findBy([
            "id" => $input->getParameter("user_ids")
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
                "user" => $member->getId(),
                "project" => $project->getId()
            ]);

            if ($contactIntegration instanceof Entity\ContactIntegration) {
                $contactIntegration->setDeleted(true);
            }

            if ($project->getQueueNumber() && !is_null($member->getPbxConfig())) {
                try {
                    // Удаление из очереди
                    $this->PHPAMIClientService->removeFromQueue(
                        queue: $project->getQueueNumber(),
                        interface: sprintf("PJSIP/%s", $member->getPbxConfig()->getLogin())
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