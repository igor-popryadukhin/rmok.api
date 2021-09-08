<?php


namespace Src\Component\CommandBus\Command\Contact;


use Src\Classes\ProjectSettingsLead;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\ForbiddenException;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 */
class ContactGetQueueList extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
{

    /**
     * @param InputInterface $input
     *
     * @return void
     * @throws ForbiddenException
     */
    public function beforeHandle(InputInterface $input)
    {
        if (!$this->getUser()->getProject() instanceof Entity\Project) {
            throw new ForbiddenException(
                "Для получения списка, требуется установить проект.",
                "require_set_project"
            );
        }
    }

    /**
     * @param InputInterface                                   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Src\Exception\Http\ForbiddenException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {

        $currentProject = $this->getUser()->getProject();

        // Получаем настройки проекта для построения запросов
        $projectSettings = (new ProjectSettingsLead())->getSettings($currentProject->getName());

        if (!$projectSettings) {
            throw new ForbiddenException("Параметры очередности проекта не установлены", "no_settings_project");
        }

        $contactRepository = $this->getRepository(Entity\Contact::class);

        $paginator = $contactRepository->findSmartSortLeads([
            "owner_id" => $this->getUser()->getId(),
            "projectSettings" => $projectSettings,
            "project_id" => $currentProject->getId(),
            "offset" => $input->getParameter("offset", 0),
            "count" => $input->getParameter("count", 100),
        ]);

        $output->write([
            "meta" => [
                "count" => $paginator->count()
            ],
            "data" => $this->normalizer->normalize($paginator->getQuery()->getResult())
        ]);
    }

    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
     *
     * @param InputInterface $input
     *
     * @return void
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "offset" => [
                            new Assert\Optional([
                                new Assert\PositiveOrZero(),
                            ])
                        ],
                        "count" => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ])
                        ]
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}
