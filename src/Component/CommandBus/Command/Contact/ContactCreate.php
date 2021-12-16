<?php

namespace App\Component\CommandBus\Command\Contact;

use Exception;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http\UnprocessableEntity;
use App\Message\SetTimeZoneContact;
use App\Service\LibPhoneNumber;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 *
 */
class ContactCreate extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{
    private LibPhoneNumber $libPhoneNumber;
    private MessageBusInterface $messageBus;

    /**
     * @param LibPhoneNumber      $libPhoneNumber
     * @param MessageBusInterface $messageBus
     */
    public function __construct(
        LibPhoneNumber $libPhoneNumber,
        MessageBusInterface $messageBus
    )
    {
        $this->libPhoneNumber = $libPhoneNumber;
        $this->messageBus = $messageBus;
    }

    /**
     * @throws UnprocessableEntity
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $contactTagRepository = $this->getRepository(Entity\ContactTag::class);

        $contact = new Entity\Contact(
            $this->getUser()->getOrganization(),
            $this->getUser()
        );
        $contact->setFirstName($input->getParameter("first_name"));
        $contact->setLastName($input->getParameter("last_name"));
        $contact->setMiddleName($input->getParameter("middle_name"));
        $contact->setNotes($input->getParameter("notes"));
        $contact->setCity($input->getParameter("city"));
        $contact->setRegion($input->getParameter("region"));
        $contact->setAddress($input->getParameter("address"));
        $contact->setOwner($this->getUser());
        $contact->setProject($this->getUser()->getProject());
        $contact->setUtcOffset((int)$input->getParameter("utc_offset", 0));

        // Emails
        $emails = $input->getParameter("emails", []);
        foreach ($emails as $item) {

            $contactEmail = new Entity\ContactEmail();
            $contactEmail->setValue($item["value"]);
            $contactEmail->setLabel($item["label"]);
            $contactEmail->setContact($contact);

            $this->getEntityManager()->persist($contactEmail);
        }

        // Phones
        $phones = $input->getParameter("phones", []);
        $country_code = "RU";
        foreach ($phones as $item) {
            $number = $this->libPhoneNumber->parsePhoneNumber($item["value"], $country_code); // TODO: Region code optional

            $contactPhone = new Entity\ContactPhone($contact);
            $contactPhone->setRaw($this->libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::E164));
            $contactPhone->setCountryCode($country_code);
            $contactPhone->setCountryCallingCode($number->getCountryCode());
            $contactPhone->setInternational($this->libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::INTERNATIONAL));
            $contactPhone->setLabel(empty(!$item["label"]) ? $item["label"] : null);

            $this->getEntityManager()->persist($contactPhone);
        }

        // Tags
        $tags = $input->getParameter("tags", []);
        foreach ($tags as $item) {
            if (!isset($item["id"]) || $item["id"] <= 0) {

                // Проверка на уникальность. UNIQ в entity не добавить т.к. в разных
                // организациях могут быть одинаковые имена.
                // TODO: REVISION Можно добавить группу уникальных полей!
                if ($contactTagRepository->findOneBy(["name" => $item["name"]])) {
                    throw new UnprocessableEntity("Tag \"{$item["name"]}\" not unique", "tag_not_unique");
                }

                // Создания новых тегов
                $tags = new Entity\ContactTag();
                $tags->setName($item["name"]);
                $tags->setColor($item["color"]);
                $tags->setOrganization($this->getUser()->getOrganization());
                $this->getEntityManager()->persist($tags);
                $contact->addTags($tags);
            } else {
                // Привязка существующих тегов
                $tags = $contactTagRepository->find($item["id"]);
                if ($tags) {
                    if ($tags instanceof Entity\ContactTag) {
                        $this->getEntityManager()->persist($tags);
                        $contact->addTags($tags);
                    }
                }
            }
        }

        $this->getEntityManager()->persist($contact);
        $this->getEntityManager()->flush();

        // Установка таймзоны
        $this->messageBus->dispatch(new SetTimeZoneContact());

        $output->write([
            "id" => $contact->getId()
        ]);
    }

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
                    "first_name" => [
                        new Assert\Length(["max" => 255])
                    ],

                    "last_name" => [
                        new Assert\Length(["max" => 255])
                    ],

                    "middle_name" => [
                        new Assert\Length(["max" => 255])
                    ],

                    "notes" => [
                        new Assert\Optional([
                            new Assert\Type(["type" => "string"]),
                            new Assert\Length(["max" => 3000])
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

                    "phones" => [
                        new Assert\Type("array"),
                        new Assert\All([
                            "constraints" => new Assert\Collection([
                                "label" => [
                                    new Assert\Length(["max" => 50])
                                ],
                                "value" => [
                                    new Assert\Callback([
                                        "callback" => function ($object, ExecutionContextInterface $context) {
                                            if (!$this->ValidatePhoneNumber($object)) {
                                                $context
                                                    ->buildViolation("Invalid number format")
                                                    ->addViolation();
                                            }
                                        }
                                    ])
                                ]
                            ])
                        ])
                    ],

                    "emails" => [
                        new Assert\Optional([
                            "constraints" => [
                                new Assert\Type("array"),
                                new Assert\All([
                                    "constraints" => new Assert\Collection([
                                        "label" => [
                                            new Assert\Length(["max" => 100])
                                        ],
                                        "value" => [
                                            new Assert\Email()
                                        ]
                                    ])
                                ])
                            ]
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
                    "utc_offset" => [
                        new Assert\Optional([
                            new Assert\Range([
                                "min" => -12,
                                "max" => 12
                            ])
                        ])
                    ],
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param string $text
     * @param string $defaultRegion
     *
     * @return bool
     */
    private function ValidatePhoneNumber(string $text, $defaultRegion = "RU"): bool
    {
        $util = PhoneNumberUtil::getInstance();
        try {
            return $util->isValidNumber($util->parse($text, $defaultRegion));
        } catch (Exception $exception) {
            return false;
        }
    }
}
