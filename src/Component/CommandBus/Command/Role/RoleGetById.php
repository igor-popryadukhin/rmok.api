<?php

namespace App\Component\CommandBus\Command\Role;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http\NotFoundException;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class RoleGetById extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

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
                    "id" => [
                        new Assert\Required(),
                        new Assert\Positive()
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var UserRoleRepository $roleRepository */
        $roleRepository = $this->getRepository(Entity\Role::class);

        if (!$roleRepository->find($input->getParameter("id")) instanceof Entity\Role) {
            throw new NotFoundException("Role not found");
        }

        $output->write($this->normalizer
            ->normalize($roleRepository
                ->find($input->getParameter("id")), null, ["permissions"]));
    }
}