<?php

namespace App\Component\CommandBus\Command\User;

use App\Component\CommandBus;
use App\Entity;
use App\Repository\UserRepository;
use DateTime;
use DateTimeInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * UserCreate.
 */
class UserGet extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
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
                        'user_group_id' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                        'offset' => [
                            new Assert\Optional([
                                new Assert\Type(['string']),
                            ]),
                        ],
                        'count' => [
                            new Assert\Optional([
                                new Assert\Type(['string']),
                            ]),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output): void
    {
        /** @var UserRepository $userRepository */
        $userRepository = $this->getRepository(Entity\User::class);

        $paginator = $userRepository
            ->fetch(
                q: $input->getParameter('q', null),
                project_id: $input->getParameter('project_id', 0),
                offset: $input->getParameter('offset', 0),
                count: $input->getParameter('count', 100)
            );

        $output->write([
            'meta' => [
                'count' => $paginator->count(),
            ],
            'data' => array_map(fn ($item) => $this->normalize($item), $paginator->getQuery()->getArrayResult()),
        ]);
    }

    private function normalize(array $item): array
    {
        $normalized = [
            'id' => intval($item['id']),
            'uuid' => $item['uuid'],
            'first_name' => $item['first_name'],
            'last_name' => $item['last_name'],
            'middle_name' => $item['middle_name'],
            'login' => $item['login'],
            'last_activity_at' => $item['last_activity_at'],
            'online' => false,
        ];

        if ($item['last_activity_at'] instanceof DateTimeInterface) {
            $normalized['online'] = $item['last_activity_at'] > new DateTime('1 minutes ago');
        }

        $normalized['project'] = null;
        if ($item['project_id']) {
            $normalized['project'] = [
                'id' => $item['project_id'],
                'name' => $item['project_name'],
            ];
        }

        $normalized['abbreviation'] = join('', [
            mb_substr($item['last_name'], 0, 1),
            mb_substr($item['first_name'], 0, 1),
        ]);

        $normalized['full_name'] = join(' ', [
            $item['last_name'],
            $item['first_name'],
            $item['middle_name'],
        ]);

        return $normalized;
    }
}
