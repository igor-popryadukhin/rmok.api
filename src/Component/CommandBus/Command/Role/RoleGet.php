<?php

namespace Src\Component\CommandBus\Command\Role;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Src\Repository\UserRoleRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * RoleGet
 */
class RoleGet extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     * @param InputInterface $input
     *
     * @return \Symfony\Component\HttpFoundation\JsonResponse
     * @throws ExceptionInterface
     */
    public function handle(InputInterface $input): JsonResponse
    {
        /** @var UserRoleRepository $roleRepository */
        $roleRepository = $this->getRepository(Entity\UserRole::class);

        $roles = $roleRepository->get(
            $input->getParameter("offset", 0),
            $input->getParameter("count", 50)
        );

        $rolesNormalized = $this->normalizer->normalize($roles->getQuery()->getResult());

        return $this->json([
            "meta" => [
                "type" => gettype($rolesNormalized),
                "count" => $roles->count()
            ],
            "data" => $rolesNormalized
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
    }
}