<?php

namespace App\Component\CommandBus\Command\Chat;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use App\Exception\Http as Http;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Создаем сессию
 *
 */
class ChatIntegrationSessionCreate extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(CommandBus\Input\InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [

                    ]
                ])
            );


        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \App\Exception\Http\ConflictException
     * @throws \App\Exception\Http\InternalServerError
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $messengerIntegration = $this
            ->getRepository(Entity\ChatMessengerIntegration::class)
            ->find($input->getParameter("id"));

        if (!$messengerIntegration instanceof Entity\ChatMessengerIntegration) {
            throw new Http\InternalServerError("The messenger integration params is not available");
        }

        // Запрос к сервису АПИ. Если получены параметры, то отправляем их на клиент.
        // QR-CODE или статус успешности для смс кода


    }
}
