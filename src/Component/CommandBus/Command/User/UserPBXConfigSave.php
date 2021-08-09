<?php

namespace Src\Component\CommandBus\Command\User;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Возвращает данные параметров пользователя для подключения к телефонии.
 *
 * UserPBXConfigGet
 */
class UserPBXConfigSave extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{
    /**
     * @param InputInterface $input
     *
     * @return JsonResponse
     */
    public function handle(InputInterface $input): JsonResponse
    {
        $targetUser = $this->getRepository(Entity\User::class)->find($input->getParameter("user_id"));

        $pbxConfig = $targetUser->getPbxConfig() ?? new Entity\UserPBXConfig();

        $pbxConfig->setDisplayName($input->getParameter("display_name"));
        $pbxConfig->setLogin($input->getParameter("login"));
        $pbxConfig->setPassword($input->getParameter("password"));
        $pbxConfig->setServer($input->getParameter("server"));
        $pbxConfig->setPort($input->getParameter("port"));

        $pbxConfig->setUser($targetUser);

        $httpStatusCode = 200;
        if (!$this->getEntityManager()->contains($pbxConfig)) {
            $this->getEntityManager()->persist($pbxConfig);
            $httpStatusCode = 201;
        }

        $this->getEntityManager()->flush();

        return $this->json([
            "message" => "Successfully"
        ], $httpStatusCode);
    }

    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
     *
     * @param InputInterface $input
     *
     * @return ConstraintViolationListInterface
     */
    public function validate(InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection(
                    [
                        "user_id" => [
                            new Assert\Required(),
                            new Assert\Positive()
                        ],

                        "display_name" => [
                            new Assert\Optional([
                                new Assert\Length(["max" => 10])
                            ])
                        ],

                        "login" => [
                            new Assert\Required(),
                            new Assert\Length(["max" => 255])
                        ],

                        "password" => [
                            new Assert\Optional([
                                new Assert\Length(["max" => 255])
                            ])
                        ],

                        "server" => [
                            new Assert\Required()
                        ],

                        "port" => [
                            new Assert\Required(),
                            new Assert\Positive()
                        ]
                    ]
                ));
    }
}