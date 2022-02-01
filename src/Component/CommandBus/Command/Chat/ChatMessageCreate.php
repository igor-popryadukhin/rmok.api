<?php

namespace App\Component\CommandBus\Command\Chat;

use App\Component\CommandBus as CommandBus;
use App\DBAL\MessageDirectionType;
use App\DBAL\MessageStatusType;
use App\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Создаёт новое сообщение
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ChatMessageCreate extends CommandBus\AbstractCommand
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
                        "contact_id" => [
                            new Assert\Required(),
                            new Assert\Positive()
                        ],
                        "text" => [
                            new Assert\Required()
                        ],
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

        $contact = $this->getRepository(Entity\Contact::class)
            ->find($input->getParameter("contact_id"));

        $message = new Entity\ChatMessage(
            messenger: $contact->getDefaultChatChannel()->getMessenger(),
            contact: $contact,
            owner: $this->getUser(),
            direction: MessageDirectionType::OUTGOING
        );

        $message->setText($input->getParameter("text"));
        $message->setStatus(MessageStatusType::SENT);

        $this->getEntityManager()->persist($message);
        $this->getEntityManager()->flush();

        $output->write([
            "id" => $message->getId()
        ]);
    }
}