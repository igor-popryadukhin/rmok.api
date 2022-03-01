<?php

namespace App\Component\CommandBus\Command\WebHook;

use App\Component\CommandBus\{AbstractCommand,
    CommandBusHandleInterface,
    CommandBusValidator,
    Input\InputInterface,
    Output\OutputInterface};
use App\Entity as Entity;
use App\Exception\Http as HttpException;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class WebHooksUserStatus
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "user_uuid" => [
                            new Assert\Required(),
                            new Assert\Uuid()
                        ],
                        "status" => [
                            new Assert\Required(),
                        ]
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
     * @throws \App\Exception\Http\UnprocessableEntity
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $user = $this->getRepository(Entity\User::class)
            ->findOneBy(["uuid" => $input->getParameter("user_uuid")]);

        if (!$user instanceof Entity\User) {
            throw new HttpException\UnprocessableEntity("User not available");
        }

        $type = $this->getRepository(Entity\StatisticManagerEmploymentType::class)
            ->findOneBy([
                "key" => $input->getParameter("status")
            ]);

        if (!$type instanceof Entity\StatisticManagerEmploymentType) {
            throw new HttpException\UnprocessableEntity("This type is not available");
        }

        $statsActivity = new Entity\StatisticManagerEmployment(
            user: $user,
            type: $type,
            seconds: $input->getParameter("seconds")
        );

        $this->getEntityManager()->persist($statsActivity);
        $this->getEntityManager()->flush();
    }
}