<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http as HttpException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use libphonenumber\RegionCode;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Выполняет проверку, является ли текущий номер телефона действительным номером контакт листа.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactExistsByPhoneNumber
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{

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
                        "phone_number" => [
                            new Assert\Required(),
                            new Assert\NotBlank(),
                            new Assert\Type("string")
                        ],
                        "region" => [
                            new Assert\Optional([
                                new Assert\Required(),
                                new Assert\NotBlank(),
                                new Assert\Type("string")
                            ])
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
     * @throws \App\Exception\Http\BadRequestException
     * @throws \libphonenumber\NumberParseException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $phoneNumber = PhoneNumberUtil::getInstance()
            ->parse(
                numberToParse: $input->getParameter("phone_number"),
                defaultRegion: $input->getParameter("region", RegionCode::RU)
            );

        if (!PhoneNumberUtil::getInstance()->isValidNumber($phoneNumber)) {
            throw new HttpException\BadRequestException("Некорректный номер телефона");
        }

        /** @var \App\Entity\Contact $contact */
        $contact = $this->getRepository(Entity\Contact::class)
            ->findByPhoneNumber(
                phone: PhoneNumberUtil::getInstance()->format($phoneNumber, PhoneNumberFormat::E164)
            );

        $response = [
            "id" => 0,
            "exists" => false
        ];

        if (!is_null($contact)) {
            $response["id"] = $contact->getId();
            $response["exists"] = true;
        }

        $output->write($response);
    }
}
