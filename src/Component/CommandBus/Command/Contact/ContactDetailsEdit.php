<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http\NotFoundException;
use App\Exception\Http\UnprocessableEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Обновляет контактные данные контакта.
 *
 * Например: номер телефона, адрес электронной почты и т. д.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactDetailsEdit
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{

    /**
     * @param InputInterface $input
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "id" => [
                        new Assert\Required(),
                        new Assert\Positive()

                    ],
                    "label" => [
                        new Assert\Optional([
                            "constraints" => [
                                new Assert\Length(["max" => 255])
                            ]
                        ])
                    ],
                    "value" => [
                        new Assert\Optional([
                            "constraints" => [
                                new Assert\Length(["max" => 255])
                            ]
                        ])
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @throws UnprocessableEntity
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var \App\Entity\ContactDetails $contactDetails */
        $contactDetails = $this->getRepository(Entity\ContactDetails::class)
            ->find($input->getParameter("id"));

        if (is_null($contactDetails)) {
            throw new NotFoundException("Contact details not found");
        }

        $contactDetails->setLabel($input->getParameter("label", $contactDetails->getLabel()));
        $contactDetails->setValue($input->getParameter("value", $contactDetails->getValue()));

        $this->getEntityManager()->flush();
    }
}
