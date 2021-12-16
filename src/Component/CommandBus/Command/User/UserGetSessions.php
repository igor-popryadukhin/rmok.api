<?php

namespace App\Component\CommandBus\Command\User;
use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http as Http;
use App\Repository\UserRepository;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 *
 * UserCreate
 */
class UserGetSessions
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var UserRepository $userRepository */
        $userRepository = $this->getRepository(Entity\User::class);
        /** @var \App\Repository\UserSessionRepository $userSessionsRepository */
        $userSessionsRepository = $this->getRepository(Entity\UserSession::class);

        $user = $userRepository->find($input->getParameter("user_id"));

        if (!$user instanceof Entity\User) {
            throw new Http\NotFoundException("user not found");
        }

        $paginator = $userSessionsRepository->getByUserId(
            $user->getId(),
            $input->getParameter("offset", 0),
            $input->getParameter("count", 50)
        );

        $output->write($paginator);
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
                    "fields" => [
                        "user_id" => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ])
                        ],
                        "offset" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
                            ])
                        ],
                        "count" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
                            ])
                        ],
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}