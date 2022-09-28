<?php

namespace App\Component\CommandBus\Command\Integration;

use App\Component\CommandBus;
use App\Entity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Возвращает список доступных параметров интеграций.
 *
 * ContactIntegrationGet
 */
class ContactIntegrationGet extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output): void
    {
        $contactIntegrationRepository = $this->getRepository(Entity\ContactIntegration::class);

        // Отключаю фильтрацию удалённых пользователей
        $this->getEntityManager()->getFilters()->disable('user_is_deleted');
        $criteria = [
            'q' => $input->getParameter('q', ''),
            'user_id' => $input->getParameter('user_id', 0),
            'project_id' => $input->getParameter('project_id', 0),
            'is_active' => $input->getParameter('is_active'),
        ];
        $integrations = $contactIntegrationRepository
            ->get(
                $criteria,
                [],
                $input->getParameter('offset', 0),
                $input->getParameter('count', 100)
            );

        $contactsNormalized = $this->normalizer->normalize($integrations->getQuery()->getResult());
        $output->write([
            'meta' => [
                'type' => 'array',
                'count' => $integrations->count(),
            ],
            'data' => $contactsNormalized,
        ]);
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'q' => [
                        new Assert\Optional([
                            new Assert\Type('string'),
                        ]),
                    ],
                    'project_id' => [
                        new Assert\Optional([
                            new Assert\Positive(),
                        ]),
                    ],
                    'user_id' => [
                        new Assert\Optional([
                            new Assert\Positive(),
                        ]),
                    ],
                    'is_active' => [
                        new Assert\Optional([
                            new Assert\Choice(['choices' => ['0', '1'], 'multiple' => false]),
                        ]),
                    ],
                    'offset' => [
                        new Assert\Optional([
                            new Assert\PositiveOrZero(),
                        ]),
                    ],
                    'count' => [
                        new Assert\Optional([
                            new Assert\Positive(),
                        ]),
                    ],
                ])
            );
    }
}
