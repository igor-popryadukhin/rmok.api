<?php

namespace App\Component\CommandBus\Command\WebHook;

use App\Component\CommandBus\{AbstractCommand, CommandBusHandleInterface, Input\InputInterface, Output\OutputInterface};
use App\DBAL\ContactDetailsType;
use App\Entity as Entity;
use Doctrine\ORM\EntityManagerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class WebHookWhatsApp
    extends AbstractCommand
    implements CommandBusHandleInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager
    )
    {
    }

    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Doctrine\DBAL\Exception\DriverException
     * @throws \App\Exception\Http\ConflictException
     * @throws \App\Exception\Http\InternalServerError
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        // TODO: DRAFT

        $contactDetail = $this->entityManager->getRepository(Entity\ContactDetails::class)
            ->findOneBy([
                "value_hash" => md5($input->getParameter("from"))
            ]);

        if (is_null($contactDetail)) {
            $output->write("Шалом");
            return;
        }

        if (is_null($contactDetail)) {
            $owner = $this->entityManager->getRepository(Entity\User::class)
                ->findOneBy([
                    "id" => 19
                ]);

            $messenger = $this->entityManager->getRepository(Entity\ChatMessenger::class)
                ->findOneBy([
                    "key" => "whatsapp"
                ]);

            $contact = new Entity\Contact($owner);

            $contactDetail = new Entity\ContactDetails(
                contact: $contact,
                type: ContactDetailsType::WHATSAPP,
                value: $input->getParameter("from")
            );
            $this->entityManager->persist($contactDetail);

            $contact->getContactDetails()->add($contactDetail);

            $message = new Entity\ChatMessage(
                messenger: $messenger,
                contact: $contact,
                owner: $contact->getOwner(),
                out: false
            );
        } else {
            $message = new Entity\ChatMessage(
                messenger: $contactDetail->getMessenger(),
                contact: $contactDetail->getContact(),
                owner: $contactDetail->getContact()->getOwner(),
                out: false
            );
        }

        $message->setExternalId(md5($input->getParameter("id")));

        $this->entityManager->persist($message);
        $this->entityManager->flush();
    }
}