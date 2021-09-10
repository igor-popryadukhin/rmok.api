<?php

namespace Src\Component\CommandBus\Command\Contact;

use DateTime;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Message\TransferContacts;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Передача контактов пользователям.
 */
class ContactTransfer extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{
    private MessageBusInterface $messageBus;

    /**
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     */
    public function __construct(MessageBusInterface $messageBus)
    {
        $this->messageBus = $messageBus;
    }

    /**
     * @param InputInterface $input
     *
     * @return void
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $contactIds = $input->getParameter("contact_ids");
        $userIds = $input->getParameter("user_ids");
        $targetProjectId = $input->getParameter("project_id", 0);

        // Передача контакта(ов) пользователю(ям).
        $message = new TransferContacts(
            $contactIds,
            $userIds,
            $this->getUser()->getId()
        );

        // Опционально установить новую дату создания контакта.
        $message->setProjectId($targetProjectId);

        $this->messageBus->dispatch($message);
    }

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return mixed|void
     * @throws \Src\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "contact_ids" => [
                            new Assert\Type(["array"])
                        ],
                        "user_ids" => [
                            new Assert\Type(["array"])
                        ],
                        "project_id" => [
                            new Assert\Optional([
                                new Assert\PositiveOrZero()
                            ])
                        ],
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}
