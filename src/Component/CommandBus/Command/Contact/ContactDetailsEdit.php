<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http\NotFoundException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Обновляет контактные данные контакта.
 *
 * Например: номер телефона, адрес электронной почты и т. д.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactDetailsEdit extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'id' => [
                        new Assert\Required(),
                        new Assert\Positive(),
                    ],
                    'label' => [
                        new Assert\Optional([
                            new Assert\Length(['max' => 255]),
                        ]),
                    ],
                    'value' => [
                        new Assert\Optional([
                            new Assert\Length(['max' => 255]),
                        ]),
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $contactDetails = $this->getRepository(Entity\ContactDetails::class)
            ->find($input->getParameter('id'));

        if (is_null($contactDetails)) {
            throw new NotFoundException('Contact details not found');
        }

        $contactDetails->setLabel($input->getParameter('label', $contactDetails->getLabel()));
        $contactDetails->setValue($input->getParameter('value', $contactDetails->getValue()));

        $this->getEntityManager()->flush();
    }
}
