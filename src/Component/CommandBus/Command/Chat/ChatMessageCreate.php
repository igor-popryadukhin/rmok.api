<?php

namespace App\Component\CommandBus\Command\Chat;

use App\Component\CommandBus as CommandBus;
use App\Component\Messenger as Messenger;
use App\DBAL\MessageStatusType;
use App\Entity as Entity;
use App\Exception\Http as HttpException;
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
     * @throws \App\Exception\Http\ForbiddenException
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output): void
    {
        $channel = $this->getRepository(Entity\ContactMessenger::class)
            ->findOneBy([
                "contact" => $input->getParameter("contact_id")
            ]);

        if (is_null($channel->getContactDetails())) {
            throw new HttpException\ForbiddenException("Not allowed to send messages to this channel");
        }

        $message = new Entity\ChatMessage(
            messenger: $channel->getMessenger(), // TODO: Fixme
            contact: $channel->getContact(),
            owner: $this->getUser(),
            out: true
        );

        $message->setText($input->getParameter("text"));
        $message->setStatus(MessageStatusType::SENT);

        $messenger = new Messenger\Messenger($this->adapterFactory($channel->getMessenger()->getStringID()));
        $result = $messenger->send(
            to: $channel->getContactDetails()->getValue(),
            message: $message->getText()
        );

        $message->setExternalId(md5($result["id"]));

        $this->getEntityManager()->persist($message);
        $this->getEntityManager()->flush();

        $output->write([
            "id" => $message->getId()
        ]);
    }


    /**
     * @param string $key
     *
     * @return \App\Component\Messenger\Adapter\Telegram|\App\Component\Messenger\Adapter\Whatsapp
     */
    private function adapterFactory (string $key)
    {
        return match ($key) {
            "telegram" => new Messenger\Adapter\Telegram(),
            "whatsapp" => new Messenger\Adapter\Whatsapp(
                endpoint: "https://whatsapp.ms.rmok.tech"
            ),
        };
    }
}