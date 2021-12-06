<?php

namespace Src\Component\CommandBus\Command\User;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Exception\Http as Http;
use Src\Repository\UserRepository;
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
     * @param \Src\Component\CommandBus\Input\InputInterface   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \Src\Exception\Http\NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var UserRepository $userRepository */
        $userRepository = $this->getRepository(Entity\User::class);
        /** @var \Src\Repository\UserSessionRepository $userSessionsRepository */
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
     * @throws \Src\Exception\Http\BadRequestException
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