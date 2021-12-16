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
 * RoleEdit
 */
class RoleEdit extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Doctrine\DBAL\ConnectionException
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {

        $role = $this->getRepository(Entity\UserRole::class)
            ->find($input->getParameter("role_id"));

        if (!$role instanceof Entity\UserRole) {
            throw new NotFoundException("Role not found.");
        }

        $this->getEntityManager()->getConnection()->beginTransaction();

        $role->setName($input->getParameter("name", $role->getName()));

        // Аннулировать все предыдущие разрешения, далее установим новые
        $role->getPermissions()->map(function ($e) {
            $this->getEntityManager()->remove($e);
        });

        $role->getPermissions()->clear();
        $this->getEntityManager()->flush();

        // Устанавливаю новые разрешения
        foreach ($input->getParameter("attributes", []) as $permission) {
            $role->getPermissions()->add(new Entity\Permission($permission, $role));
        }

        $this->getEntityManager()->flush();
        $this->getEntityManager()->getConnection()->commit();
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
                    "role_id" => [
                        new Assert\Positive()
                    ],

                    "name" => [
                        new Assert\Optional([])
                    ],

                    "attributes" => [
                        new Assert\Optional([
                            new Assert\Type("array")
                        ])
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}