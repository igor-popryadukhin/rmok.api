<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\DBAL\ContactDetailsType;
use App\Entity as Entity;
use App\Exception\Http\NotFoundException;
use App\Exception\Http\UnprocessableEntity;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactEdit
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{
    /**
     * @param \Doctrine\ORM\EntityManagerInterface $entityManager
     */
    public function __construct(
        private EntityManagerInterface $entityManager
    )
    {}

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
                        new Assert\Type("int"),
                        new Assert\Positive()

                    ],
                    "first_name" => [
                        new Assert\Optional([
                            "constraints" => [
                                new Assert\Length(["max" => 255])
                            ]
                        ])
                    ],
                    "last_name" => [
                        new Assert\Optional([
                            "constraints" => [
                                new Assert\Length(["max" => 255])
                            ]
                        ])
                    ],
                    "middle_name" => [
                        new Assert\Optional([
                            "constraints" => [
                                new Assert\Length(["max" => 255])
                            ]
                        ])
                    ],
                    "notes" => [
                        new Assert\Optional([
                            "constraints" => [
                                new Assert\Type("string"),
                                new Assert\Length(["max" => 3000])
                            ]
                        ])
                    ],
                    "city" => [
                        new Assert\Optional([
                            new Assert\Type(["type" => "string"]),
                            new Assert\Length(["max" => 255])
                        ])
                    ],
                    "region" => [
                        new Assert\Optional([
                            new Assert\Type(["type" => "string"]),
                            new Assert\Length(["max" => 255])
                        ])
                    ],
                    "address" => [
                        new Assert\Optional([
                            new Assert\Type(["type" => "string"]),
                            new Assert\Length(["max" => 255])
                        ])
                    ],
                    "tags" => [
                        new Assert\Optional([
                            "constraints" => [
                                new Assert\Type(["type" => "array"]),
                                new Assert\All([
                                    "constraints" => new Assert\Collection([
                                        "name" => [
                                            new Assert\Length(["max" => 50, "min" => 1])
                                        ],
                                        "color" => [
                                            new Assert\Length(["max" => 9])
                                        ]
                                    ])
                                ])
                            ]
                        ])
                    ],
                    "default_phone_id" => [
                        new Assert\Optional([
                            "constraints" => [
                                new Assert\Type("int"),
                                new Assert\Positive(),
                                new Assert\Callback([
                                    "callback" => function ($object, ExecutionContextInterface $context, $payload)
                                    {
                                        $entity = $this->entityManager->getRepository(Entity\ContactDetails::class)
                                            ->find($object);

                                        if (is_null($entity) || $entity->getType() !== ContactDetailsType::PHONE) {
                                            $context->buildViolation('Default phone number not found')
                                                ->setInvalidValue($object)
                                                ->addViolation();
                                        }
                                    }
                                ])
                            ]
                        ])
                    ],
                    "dialog_status" => [
                        new Assert\Optional([
                            new Assert\Type("bool")
                        ])
                    ],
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
        $contact = $this->getRepository(Entity\Contact::class)
            ->find($input->getParameter("id"));

        if (!$contact instanceof Entity\Contact) {
            throw new NotFoundException("Contact not found");
        }

        $contact->setFirstName($input->getParameter("first_name", $contact->getFirstName()));
        $contact->setLastName($input->getParameter("last_name", $contact->getLastName()));
        $contact->setMiddleName($input->getParameter("middle_name", $contact->getMiddleName()));
        $contact->setNotes($input->getParameter("notes", $contact->getNotes()));
        $contact->setCity($input->getParameter("city", $contact->getCity()));
        $contact->setRegion($input->getParameter("region", $contact->getRegion()));
        $contact->setAddress($input->getParameter("address", $contact->getAddress()));

        if ($input->hasParameter("default_phone_id")) {
            $contactDetails = $this->entityManager->getRepository(Entity\ContactDetails::class)
                ->find($input->getParameter("default_phone_id"));

            $contact->setContactDetailsDefault($contactDetails);
        }

        if ($input->hasParameter("dialog_status")) {
                $contact->setDialogStatus($input->getParameter("dialog_status", (bool)0));
        }

        $this->entityManager->flush();
    }
}
