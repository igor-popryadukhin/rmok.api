<?php

namespace Src\Component\CommandBus\Command\Integration;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Entity\ContactIntegration;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ConflictException;
use Src\Exception\Http\UnprocessableEntity;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Добавляет новый параметр интеграции.
 *
 * ContactIntegrationAdd
 */
class ContactIntegrationAdd extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return void
     * @throws ConflictException
     * @throws UnprocessableEntity
     */
    public function handle(InputInterface $input, OutputInterface $output): void
    {
        $userRepository = $this->getRepository(Entity\User::class);
        $contactIntegrationRepository = $this->getRepository(Entity\ContactIntegration::class);
        $projectRepository = $this->getRepository(Entity\Project::class);

        $project_id = $input->getParameter("project_id");
        $user_id = $input->getParameter("user_id");

        $integration = $contactIntegrationRepository->findOneBy([
            "project" => $project_id,
            "user" => $user_id
        ]);

        if ($integration instanceof ContactIntegration) {
            throw new ConflictException("Integration already exists.", "integration_already_exists");
        }

        $userForIntegration = $userRepository->find($user_id);
        $projectForIntegration = $projectRepository->find($project_id);

        if (!$userForIntegration instanceof Entity\User) {
            throw new UnprocessableEntity("User unavailable.");
        }

        if (!$projectForIntegration instanceof Entity\Project) {
            throw new UnprocessableEntity("Project unavailable.");
        }

        if (!$userForIntegration->getProjects()->contains($projectForIntegration)) {
            throw new UnprocessableEntity("Указанный пользователь не является участником данного проекта.");
        }

        $integration = new ContactIntegration();
        $integration->setUser($userForIntegration);
        $integration->setProject($projectForIntegration);
        $integration->setOrganization($this->getUser()->getOrganization());

        $this->getEntityManager()->persist($integration);
        $this->getEntityManager()->flush();

        $output->write([
            "id" => $integration->getId()
        ]);
    }

    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
     *
     * @param InputInterface $input
     * @return void
     * @throws BadRequestException
     */
    public function validate(InputInterface $input): void
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "project_id" => [
                        new Assert\NotBlank(),
                        new Assert\Type("integer")
                    ],
                    "user_id" => [
                        new Assert\NotBlank(),
                        new Assert\Type("integer")
                    ]
                ])
            );
        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}