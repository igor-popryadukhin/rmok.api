<?php

namespace App\Component\CommandBus\Command\WebHook;

use App\Component\CommandBus;
use App\DBAL\ContactDetailsType;
use App\Entity;
use Psr\Log\LoggerInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class WebHookWhatsApp extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface
{
    public function __construct(
        private LoggerInterface $logger
    ) {
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $data = $input->getParameter('data');
        $this->logger->debug(json_encode($input->getParameters()));

        // TODO: DRAFT
        $contactDetail = $this->entityManager->getRepository(Entity\ContactDetails::class)
            ->findOneBy([
                'value' => $data['from'],
                'type' => ContactDetailsType::WHATSAPP,
            ]);

        $messenger = $this->entityManager->getRepository(Entity\ChatMessenger::class)
            ->findOneBy([
                'string_id' => ContactDetailsType::WHATSAPP,
            ]);

        if (!is_null($contactDetail)) {
            $message = new Entity\ChatMessage(
                messenger: $messenger,
                contact: $contactDetail->getContact(),
                owner: $contactDetail->getContact()->getOwner(),
                out: false
            );

            $message->setExternalId(md5($data['id']));
            $message->setText($data['text']);

            $this->entityManager->persist($message);
            $this->entityManager->flush();
        }
    }
}
