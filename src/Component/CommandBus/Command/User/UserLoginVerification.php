<?php

namespace App\Component\CommandBus\Command\User;

use App\Component\CommandBus;
use App\Entity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Class UserLoginVerification.
 */
class UserLoginVerification extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $userRepository = $this->getRepository(Entity\User::class);

        if ($input->hasParameter('q')) {
            $userLogin = $userRepository->findOneBy(['login' => $input->getParameter('q', '')]);
            $usersResult = (bool) $userLogin;
        } else {
            $usersResult = false;
        }

        $output->write($usersResult);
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
                ])
            );
    }
}
