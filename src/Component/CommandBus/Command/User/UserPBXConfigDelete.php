<?php

namespace App\Component\CommandBus\Command\User;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http\NotFoundException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Удаляет параметры конфигурации подключения к АТС.
 *
 * UserPBXConfigGet
 */
class UserPBXConfigDelete extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $targetUser = $this->getRepository(Entity\User::class)->find($input->getParameter('user_id'));

        $pbxConfig = $targetUser->getPbxConfig();

        if (!$pbxConfig instanceof Entity\UserPBXConfig) {
            throw new NotFoundException('There are no parameters for connecting to the PBX.');
        }

        $this->getEntityManager()->remove($pbxConfig);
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
                        ], ]
                )
            );
    }
}
