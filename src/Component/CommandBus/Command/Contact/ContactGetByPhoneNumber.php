<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Component\CommandBus;
use App\DBAL\ContactDetailsType;
use App\Entity;
use App\Exception\Http as HttpException;
use App\Service;
use Doctrine\Common\Collections\Criteria;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use Psr\Log\LoggerInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Возвращает информацию о контакте по номеру телефона.
 * В случае если контакт не найден, будет создан новый с параметрами по умолчанию.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactGetByPhoneNumber extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    use MatchAgainst;
    use ContactNormalizer;

    public function __construct(
        private Service\ContactsTimezone $contactsTimezoneService,
        private LoggerInterface $logger
    ) {
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'number' => [
                            new Assert\Required(),
                            new Assert\NotBlank(),
                            new Assert\Type('string'),
                        ],
                        'project_id' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $phoneNumber = PhoneNumberUtil::getInstance()
            ->parse($input->getParameter('number'), 'RU');

        if (!PhoneNumberUtil::getInstance()->isValidNumber($phoneNumber)) {
            throw new HttpException\BadRequestException('The phone number is incorrect');
        }

        $contact = $this->getRepository(Entity\Contact::class)
            ->findByPhoneNumber(
                phone: PhoneNumberUtil::getInstance()->format($phoneNumber, PhoneNumberFormat::E164),
                project_id: $input->getParameter('project_id', 0)
            );

        $flush = false;

        if (is_null($contact)) {
            // Создать контакт если не нашли.

            $contact = new Entity\Contact($this->getUser());

            $contactDetails = new Entity\ContactDetails(
                contact: $contact,
                type: ContactDetailsType::PHONE,
                value: PhoneNumberUtil::getInstance()
                    ->format($phoneNumber, PhoneNumberFormat::E164)
            );
            $contactDetails->setLabel('Мобильный');
            $this->getEntityManager()->persist($contactDetails);

            $contact->getContactDetails()->add($contactDetails);
            $contact->setContactDetailsDefault($contactDetails);

            $contact->setProject($this->getUser()->getProject());

            $this->getEntityManager()->persist($contact);

            $flush = true;
        }

        if (is_null($contact->getContactDetailsDefault())) {
            // Если номер по умолчанию не установлен.

            $details = $contact
                ->getContactDetails()
                ->matching(
                    Criteria::create()
                    ->andWhere(Criteria::expr()
                        ->eq('type', 'phone'))
                )->first();

            if (!is_null($details)) {
                $contact->setContactDetailsDefault($details);
            }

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
