<?php

namespace App\Component\CommandBus\Command\User;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http;
use App\Repository\UserRepository;
use App\Repository\UserSessionRepository;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * UserCreate.
 */
class UserGetSessions extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'user_id' => [
                            new Assert\Optional([
                                new Assert\Positive(),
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
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        /** @var UserRepository $userRepository */
        $userRepository = $this->getRepository(Entity\User::class);
        /** @var UserSessionRepository $userSessionsRepository */
        $userSessionsRepository = $this->getRepository(Entity\UserSession::class);

        $user = $userRepository->find($input->getParameter('user_id'));

        if (!$user instanceof Entity\User) {
            throw new Http\NotFoundException('user not found');
        }

        $paginator = $userSessionsRepository->getByUserId(
            id: $user->getId(),
            offset: $input->getParameter('offset', 0),
            count: $input->getParameter('count', 50)
        );

        $output->write($paginator);
    }
}
