<?php

namespace Src\Component\CommandBus\Command\Role;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Repository\UserRoleRepository;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * RoleGet
 */
class RoleGet extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     * @param InputInterface                                   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var UserRoleRepository $roleRepository */
        $roleRepository = $this->getRepository(Entity\UserRole::class);

        $roles = $roleRepository->get(
            $input->getParameter("offset", 0),
            $input->getParameter("count", 50)
        );

        $output->write($roles);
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