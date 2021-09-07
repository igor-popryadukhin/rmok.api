<?php


namespace Src\Component\CommandBus\Command\User;


use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Class UserLoginVerification
 *
 * @package Src\Component\CommandBus\Command\User
 */
class UserLoginVerification extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     * @param InputInterface  $input
     * @param OutputInterface $output
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $userRepository = $this->getRepository(Entity\User::class);

        if ($input->hasParameter("q")) {
            $userLogin = $userRepository->findOneBy(["login" => $input->getParameter("q", "")]);
            $usersResult = !!$userLogin;
        } else {
            $usersResult = false;
        }

        $output->write($usersResult);
    }

    /**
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
                            new Assert\Type("string"),
                        ])
                    ]
                ])
            );
    }
}
