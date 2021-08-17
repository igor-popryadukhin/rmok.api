<?php

namespace Src\Component\CommandBus\Command\Contact;

use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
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
    public function handle(InputInterface $input)
    {
        $contactIds = $input->getParameter("contact_ids");
        $userIds = $input->getParameter("user_ids");
        $targetProjectId = $input->getParameter("project_id", 0);

        // Передача контакта(ов) пользователю(ям).
        $this->messageBus
            ->dispatch(
                new TransferContacts(
                    $contactIds, 
                    $userIds, 
                    $targetProjectId, 
                    $this->getUser()->getId()
                ));

    }

    /**
     *
     * @param InputInterface $input
     *
     * @return \Symfony\Component\Validator\ConstraintViolationListInterface
     */
    public function validate(InputInterface $input)
    {
        return $this->validator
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
                        "new_date" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ]
                    ]
                ])
            );
    }
}