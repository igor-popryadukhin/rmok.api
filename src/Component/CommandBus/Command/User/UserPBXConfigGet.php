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
class UserPBXConfigGet extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $targetUser = $this->getRepository(Entity\User::class)->find($input->getParameter('user_id'));

        $pbxConfig = $targetUser->getPbxConfig() ?? new Entity\UserPBXConfig($targetUser);

        $output->write($pbxConfig);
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
                        ], ]
                )
            );
    }
}
