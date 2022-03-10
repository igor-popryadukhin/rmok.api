<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\DBAL\ContactDetailsType;
use App\Entity as Entity;
use App\Exception\Http as HttpException;
use App\Service as Service;
use Doctrine\Common\Collections\Criteria;
use libphonenumber\NumberParseException;
use Psr\Log\LoggerInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Возвращает информацию о контакте по его идентификатору.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactGetById
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{
    use MatchAgainst;
    use ContactNormalizer;

    public function __construct(
        private Service\ContactsTimezone $contactsTimezoneService,
        private LoggerInterface $logger
    )
    {}

    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "id" => [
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
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \App\Exception\Http\InternalServerError
     * @throws \App\Exception\Http\NotFoundException
     * @throws \App\Exception\Http\BadRequestException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $contact = $this->getRepository(Entity\Contact::class)
            ->find($input->getParameter("id"));

        if (is_null($contact)) {
            throw new HttpException\NotFoundException("Contact not fond");
        }

        $flush = false;

        if (is_null($contact->getContactDetailsDefault())) {
            /*
             * Назначаю номер телефона по умолчанию если не установлен.
             */
            $contact->setContactDetailsDefault(
                $contact->getContactDetails()
                    ->matching(Criteria::create()
                        ->andWhere(Criteria::expr()
                            ->eq("type", ContactDetailsType::PHONE))
                    )->first()
            );

            $flush = true;
        }

        if (is_null($contact->getTimezone())) {
            try {
                $this->contactsTimezoneService->setTimeZone($contact);
            } catch (\Exception $e) {
                $this->logger->error($e->getMessage(), $e->getTrace());
            }

            $flush = true;
        }

        if ($flush) {
            $this->getEntityManager()->flush();
        }

        $output->write($this->normalize($contact));
    }
}
