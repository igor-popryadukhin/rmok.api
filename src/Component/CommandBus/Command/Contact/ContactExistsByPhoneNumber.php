<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http as HttpException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use libphonenumber\RegionCode;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Выполняет проверку, является ли текущий номер телефона действительным номером контакт листа.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactExistsByPhoneNumber extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'phone_number' => [
                            new Assert\Required(),
                            new Assert\NotBlank(),
                            new Assert\Type('string'),
                        ],
                        'region' => [
                            new Assert\Optional([
                                new Assert\Required(),
                                new Assert\NotBlank(),
                                new Assert\Type('string'),
                            ]),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $phoneNumber = PhoneNumberUtil::getInstance()
            ->parse(
                numberToParse: $input->getParameter('phone_number'),
                defaultRegion: $input->getParameter('region', RegionCode::RU)
            );

        if (!PhoneNumberUtil::getInstance()->isValidNumber($phoneNumber)) {
            throw new HttpException\BadRequestException('Некорректный номер телефона');
        }

        /** @var \App\Entity\Contact $contact */
        $contact = $this->getRepository(Entity\Contact::class)
            ->findByPhoneNumber(
                phone: PhoneNumberUtil::getInstance()->format($phoneNumber, PhoneNumberFormat::E164)
            );

        $response = [
            'id' => 0,
            'exists' => false,
        ];

        if (!is_null($contact)) {
            $response['id'] = $contact->getId();
            $response['exists'] = true;
        }

        $output->write($response);
    }
}
