<?php

namespace App\Component\CommandBus\Command\WebHook;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http as HttpException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class WebHooksUserStatus extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'user_uuid' => [
                            new Assert\Required(),
                            new Assert\Uuid(),
                        ],
                        'status' => [
                            new Assert\Required(),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $user = $this->getRepository(Entity\User::class)
            ->findOneBy(['uuid' => $input->getParameter('user_uuid')]);

        if (!$user instanceof Entity\User) {
            throw new HttpException\UnprocessableEntity('User not available');
        }

        $type = $this->getRepository(Entity\StatisticManagerEmploymentType::class)
            ->findOneBy([
                'key' => $input->getParameter('status'),
            ]);

        if (!$type instanceof Entity\StatisticManagerEmploymentType) {
            throw new HttpException\UnprocessableEntity('This type is not available');
        }

        $statsActivity = new Entity\StatisticManagerEmployment(
            user: $user,
            type: $type,
            seconds: $input->getParameter('seconds')
        );

        $this->getEntityManager()->persist($statsActivity);
        $this->getEntityManager()->flush();
    }
}
