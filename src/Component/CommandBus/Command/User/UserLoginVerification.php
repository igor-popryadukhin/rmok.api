<?php


namespace App\Component\CommandBus\Command\User;


use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Class UserLoginVerification
 *
 * @package App\Component\CommandBus\Command\User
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
