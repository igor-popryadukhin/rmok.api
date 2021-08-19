<?php


namespace Src\Component\CommandBus\Command\Contact;


use Src\Classes\ProjectSettingsLead;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\ForbiddenException;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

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
     * @param InputInterface $input
     *
     * @return mixed
     * @throws ExceptionInterface|ForbiddenException
     */
    public function handle(InputInterface $input)
    {

        $currentProject = $this->getUser()->getProject();

        // Получаем настройки проекта для построения запросов
        $projectSettings = (new ProjectSettingsLead())->getSettings($currentProject->getName());

        if (!$projectSettings) {
            throw new ForbiddenException("Параметры очередности проекта не установлены", "no_settings_project");
        }

        $contactRepository = $this->getRepository(Entity\Contact::class);

        $contacts = $contactRepository->findSmartSortLeads([
            "owner_id" => $this->getUser()->getId(),
            "projectSettings" => $projectSettings,
            "project_id" => $currentProject->getId(),
            "offset" => $input->getParameter("offset", 0),
            "count" => $input->getParameter("count", 100),
        ]);

        $contactsNormalized = $this->normalizer->normalize($contacts->getData(), "json");

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $contacts->getCount()
            ],
            "data" => $contactsNormalized
        ]);
    }

    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
     *
     * @param InputInterface $input
     *
     * @return ConstraintViolationListInterface
     */
    public function validate(InputInterface $input)
    {
        return $this->validator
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
    }
}
