<?php

namespace Src\Component\CommandBus\Command\Role;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\NotFoundException;
use Src\Repository\UserRoleRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * RoleEdit
 */
class RoleEdit extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     * @param InputInterface $input
     *
     * @return \Symfony\Component\HttpFoundation\JsonResponse
     * @throws ExceptionInterface
     */
    public function handle(InputInterface $input): JsonResponse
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
        foreach ($input->getParameter("permissions", []) as $permission) {
            $role->getPermissions()->add(new Entity\Permission($permission, $role));
        }

        $this->getEntityManager()->flush();
        $this->getEntityManager()->getConnection()->commit();

        return $this->json([
            "message" => "Successfully"
        ]);
    }

    /**
     * @param InputInterface $input
     *
     * @return mixed
     */
    public function validate(InputInterface $input)
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "role_id" => [
                        new Assert\Positive()
                    ],

                    "name" => [
                        new Assert\Optional([])
                    ],

                    "permissions" => [
                        new Assert\Optional([
                            new Assert\Type("array")
                        ])
                    ]
                ])
            );
    }
}