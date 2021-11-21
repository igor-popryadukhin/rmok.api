<?php

namespace Src\Component\CommandBus\Command\Autodialer;

use Src\Component\CommandBus as CommandBus;
use Src\DBAL\UserModeType;
use Src\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerGetById extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \Src\Exception\Http\BadRequestException
     */
    public function validate(CommandBus\Input\InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "id" => [
                            new Assert\Required(),
                            new Assert\Positive()
                        ],
                    ]
                ])
            );


        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $params = $this->getRepository(Entity\AutodialerParams::class)
            ->find($input->getParameter("id"));

        $numberOnLine = $this->getRepository(Entity\User::class)
            ->count([
                "project" => $params->getProject(),
                "mode" => UserModeType::INCOMING_AUTODIALER
            ]);

        $output->write([
            "id" => $params->getId(),
            "name" => $params->getName(),
            "status" => $params->getStatus(),
            "mode" => $params->getMode(),
            "usersOnline" => $numberOnLine,
        ]);
    }
}