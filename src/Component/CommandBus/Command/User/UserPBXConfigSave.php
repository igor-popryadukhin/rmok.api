<?php

namespace App\Component\CommandBus\Command\User;

use App\Component\CommandBus;
use App\Entity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Возвращает данные параметров пользователя для подключения к телефонии.
 *
 * UserPBXConfigGet
 */
class UserPBXConfigSave extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $targetUser = $this->getRepository(Entity\User::class)->find($input->getParameter('user_id'));

        $pbxConfig = $targetUser->getPbxConfig() ?? new Entity\UserPBXConfig($targetUser);

        $pbxConfig->setDisplayName($input->getParameter('display_name'));
        $pbxConfig->setLogin($input->getParameter('login'));
        $pbxConfig->setPassword($input->getParameter('password'));
        $pbxConfig->setSchema($input->getParameter('schema', 'wss'));
        $pbxConfig->setServer($input->getParameter('server'));
        $pbxConfig->setPort($input->getParameter('port'));

        $pbxConfig->setUser($targetUser);

        if (!$this->getEntityManager()->contains($pbxConfig)) {
            $this->getEntityManager()->persist($pbxConfig);
        }

        $this->getEntityManager()->flush();
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection(
                    [
                        'user_id' => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],

                        'display_name' => [
                            new Assert\Optional([
                                new Assert\Length(['max' => 10]),
                            ]),
                        ],

                        'login' => [
                            new Assert\Required(),
                            new Assert\Length(['max' => 255]),
                        ],

                        'password' => [
                            new Assert\Optional([
                                new Assert\Length(['max' => 255]),
                            ]),
                        ],

                        'server' => [
                            new Assert\Required(),
                        ],

                        'port' => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],
                    ]
                )
            );
    }
}
