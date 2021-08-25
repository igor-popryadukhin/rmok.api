<?php

namespace Src\Component\CommandBus\Command\Integration;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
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
     *
     * @return \Symfony\Component\HttpFoundation\JsonResponse
     * @throws ExceptionInterface
     */
    public function handle(InputInterface $input, OutputInterface $output): JsonResponse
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

        return $this->json([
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
     * @return ConstraintViolationListInterface
     */
    public function validate(InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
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
    }
}