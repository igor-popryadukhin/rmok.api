<?php

namespace App\Component\CommandBus\Command\Integration;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http\BadRequestException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Возвращает список доступных параметров интеграций.
 *
 * ContactIntegrationGet
 */
class ContactIntegrationGet extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return void
     * @throws ExceptionInterface
     */
    public function handle(InputInterface $input, OutputInterface $output): void
    {
        $contactIntegrationRepository = $this->getRepository(Entity\ContactIntegration::class);

        // Отключаю фильтрацию удалённых пользователей
        $this->getEntityManager()->getFilters()->disable("user_is_deleted");
        $criteria = [
            "q" => $input->getParameter("q", ""),
            "user_id" => $input->getParameter("user_id", 0),
            "project_id" => $input->getParameter("project_id", 0),
            "is_active" => $input->getParameter("is_active")
        ];
        $integrations = $contactIntegrationRepository
            ->get($criteria, [],
                $input->getParameter("offset", 0),
                $input->getParameter("count", 100)
            );

        $contactsNormalized = $this->normalizer->normalize($integrations->getQuery()->getResult());
        $output->write([
            "meta" => [
                "type" => "array",
                "count" => $integrations->count()
            ],
            "data" => $contactsNormalized
        ]);
    }

    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
     *
     * @param InputInterface $input
     *
     * @return void
     * @throws BadRequestException
     */
    public function validate(InputInterface $input): void
    {
        $violations =  $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "q" => [
                        new Assert\Optional([
                            new Assert\Type("string")
                        ])
                    ],
                    "project_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],
                    "user_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],
                    "is_active" => [
                        new Assert\Optional([
                            new Assert\Choice(["choices"=> ["0", "1"], "multiple" => false])
                        ])
                    ],
                    "offset" => [
                        new Assert\Optional([
                            new Assert\PositiveOrZero()
                        ])
                    ],
                    "count" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ]
                ])
            );
        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}