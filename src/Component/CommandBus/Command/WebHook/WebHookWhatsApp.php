<?php

namespace App\Component\CommandBus\Command\WebHook;

use App\Component\CommandBus\{AbstractCommand, CommandBusHandleInterface, Input\InputInterface, Output\OutputInterface};
use App\DBAL\ContactDetailsType;
use App\Entity as Entity;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class WebHookWhatsApp
    extends AbstractCommand
    implements CommandBusHandleInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private LoggerInterface        $logger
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
        $data = $input->getParameter("data");
        $this->logger->debug(json_encode($input->getParameters()));

        // TODO: DRAFT
        $contactDetail = $this->entityManager->getRepository(Entity\ContactDetails::class)
            ->findOneBy([
                "value" => $data["from"],
                "type" => ContactDetailsType::WHATSAPP
            ]);

        $messenger = $this->entityManager->getRepository(Entity\ChatMessenger::class)
            ->findOneBy([
                "string_id" => ContactDetailsType::WHATSAPP
            ]);

        if (!is_null($contactDetail)) {
            $message = new Entity\ChatMessage(
                messenger: $messenger,
                contact: $contactDetail->getContact(),
                owner: $contactDetail->getContact()->getOwner(),
                out: false
            );

            $message->setExternalId(md5($data["id"]));
            $message->setText($data["text"]);

            $this->entityManager->persist($message);
            $this->entityManager->flush();
        }
    }
}