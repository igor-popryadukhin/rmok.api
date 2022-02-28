<?php


namespace App\Component\CommandBus\Command\Contact;


use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http as HttpException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;


/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactSetChannel
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{
    use MatchAgainst;

    private MessageBusInterface $messageBus;

    /**
     * @param MessageBusInterface $messageBus
     */
    public function __construct(MessageBusInterface $messageBus)
    {
        $this->messageBus = $messageBus;
    }

    /**
     *
     * @param InputInterface $input
     *
     * @return void
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "channel_id" => [
                            new Assert\Required(),
                            new Assert\Positive()
                        ]
                    ]
                ])
            );


        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param InputInterface  $input
     * @param OutputInterface $output
     *
     * @throws \Exception
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        // Поиск контактной информации по идентификатору
        $contactDetails = $this->getRepository(Entity\ContactDetails::class)
            ->find($input->getParameter("channel_id"));

        if (is_null($contactDetails)) {
            // Говорим клиенту, что запрашиваемый канал не найден.
            throw new HttpException\NotFoundException("Channel not found");
        }

        // Нахожу мессенджер
        $messenger = $this->findMessenger($contactDetails->getType());

        if (is_null($messenger)) {
            throw new HttpException\ConflictException("Messenger not available");
        }

        // Нахожу активный канал общения
        $contactChannel = $this->getRepository(Entity\ContactMessenger::class)
            ->findOneBy([
                "contact" => $contactDetails->getContact()
            ]);

        if (is_null($contactChannel)) {
            // Создаю канал если активный канал не найден.
            $contactChannel = new Entity\ContactMessenger(
                 contact: $contactDetails->getContact(),
                 contact_details: $contactDetails,
                 messenger: $messenger
            );

            $this->getEntityManager()->persist($contactChannel);
        } else {
            $contactChannel->setContactDetails($contactDetails);
            $contactChannel->setMessenger($messenger);
        }

        $this->getEntityManager()->flush();
    }

    /**
     * @param string $string_id
     *
     * @return \App\Entity\ChatMessenger|null
     */
    private function findMessenger (string $string_id): ?Entity\ChatMessenger
    {
        return $this->getRepository(Entity\ChatMessenger::class)
            ->findOneBy([
                "string_id" => $string_id
            ]);
    }
}
