<?php

namespace App\Component\CommandBus\Command\Chat;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Удаляем сессию
 *
 */
class ChatIntegrationSessionDelete extends CommandBus\AbstractCommand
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
            // Запрос к сервису АПИ на выход из сессии
            // Генерируем новое значение поля session_name
            // Устанавливаем поле session_status в inactive
    }
}
