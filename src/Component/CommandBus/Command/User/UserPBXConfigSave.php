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
 * Возвращает данные параметров пользователя для подключения к телефонии.
 *
 * UserPBXConfigGet
 */
class UserPBXConfigSave extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{
    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $targetUser = $this->getRepository(Entity\User::class)->find($input->getParameter("user_id"));

        $pbxConfig = $targetUser->getPbxConfig() ?? new Entity\UserPBXConfig($targetUser);

        $pbxConfig->setDisplayName($input->getParameter("display_name"));
        $pbxConfig->setLogin($input->getParameter("login"));
        $pbxConfig->setPassword($input->getParameter("password"));
        $pbxConfig->setSchema($input->getParameter("schema", "wss"));
        $pbxConfig->setServer($input->getParameter("server"));
        $pbxConfig->setPort($input->getParameter("port"));

        $pbxConfig->setUser($targetUser);


        if (!$this->getEntityManager()->contains($pbxConfig)) {
            $this->getEntityManager()->persist($pbxConfig);
        }

        $this->getEntityManager()->flush();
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