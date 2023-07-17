<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Component\CommandBus;
use App\DBAL\ContactDetailsType;
use App\Entity;
use App\Exception\Http\UnprocessableEntity;
use App\Message\SetTimeZoneContact;
use App\Service\LibPhoneNumber;
use Exception;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

class ContactCreate extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    private LibPhoneNumber $libPhoneNumber;
    private MessageBusInterface $messageBus;

    public function __construct(
        LibPhoneNumber $libPhoneNumber,
        MessageBusInterface $messageBus
    ) {
        $this->libPhoneNumber = $libPhoneNumber;
        $this->messageBus = $messageBus;
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'first_name' => [
                        new Assert\Length(['max' => 255]),
                    ],

                    'last_name' => [
                        new Assert\Length(['max' => 255]),
                    ],

                    'middle_name' => [
                        new Assert\Length(['max' => 255]),
                    ],

                    'notes' => [
                        new Assert\Optional([
                            new Assert\Type(['type' => 'string']),
                            new Assert\Length(['max' => 3000]),
                        ]),
                    ],

                    'city' => [
                        new Assert\Optional([
                            new Assert\Type(['type' => 'string']),
                            new Assert\Length(['max' => 255]),
                        ]),
                    ],

                    'region' => [
                        new Assert\Optional([
                            new Assert\Type(['type' => 'string']),
                            new Assert\Length(['max' => 255]),
                        ]),
                    ],

                    'address' => [
                        new Assert\Optional([
                            new Assert\Type(['type' => 'string']),
                            new Assert\Length(['max' => 255]),
                        ]),
                    ],

                    'phones' => [
                        new Assert\Type('array'),
                        new Assert\All([
                            'constraints' => new Assert\Collection([
                                'label' => [
                                    new Assert\Length(['max' => 50]),
                                ],
                                'value' => [
                                    new Assert\Callback([
                                        'callback' => function ($object, ExecutionContextInterface $context) {
                                            if (!$this->ValidatePhoneNumber($object)) {
                                                $context
                                                    ->buildViolation('Invalid number format')
                                                    ->addViolation();
                                            }
                                        },
                                    ]),
                                ],
                            ]),
                        ]),
                    ],

                    'emails' => [
                        new Assert\Optional([
                            'constraints' => [
                                new Assert\Type('array'),
                                new Assert\All([
                                    'constraints' => new Assert\Collection([
                                        'label' => [
                                            new Assert\Length(['max' => 100]),
                                        ],
                                        'value' => [
                                            new Assert\Email(),
                                        ],
                                    ]),
                                ]),
                            ],
                        ]),
                    ],

                    'tags' => [
                        new Assert\Optional([
                            'constraints' => [
                                new Assert\Type(['type' => 'array']),
                                new Assert\All([
                                    'constraints' => new Assert\Collection([
                                        'name' => [
                                            new Assert\Length(['max' => 50, 'min' => 1]),
                                        ],
                                        'color' => [
                                            new Assert\Length(['max' => 9]),
                                        ],
                                    ]),
                                ]),
                            ],
                        ]),
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $contactTagRepository = $this->getRepository(Entity\ContactTag::class);

        $contact = new Entity\Contact($this->getUser());
        $contact->setFirstName($input->getParameter('first_name'));
        $contact->setLastName($input->getParameter('last_name'));
        $contact->setMiddleName($input->getParameter('middle_name'));
        $contact->setNotes($input->getParameter('notes'));
        $contact->setCity($input->getParameter('city'));
        $contact->setRegion($input->getParameter('region'));
        $contact->setAddress($input->getParameter('address'));
        $contact->setOwner($this->getUser());
        $contact->setProject($this->getUser()->getProject());

        // Emails
        $emails = $input->getParameter('emails', []);
        foreach ($emails as $item) {
            $contactEmail = new Entity\ContactDetails(
                contact: $contact,
                type: ContactDetailsType::EMAIL,
                value: $item['value']
            );
            $contactEmail->setLabel($item['label']);

            $this->getEntityManager()->persist($contactEmail);
        }

        // Phones
        $phones = $input->getParameter('phones', []);
        $country_code = 'RU';
        foreach ($phones as $item) {
            $number = $this->libPhoneNumber->parsePhoneNumber($item['value'], $country_code); // TODO: Region code optional

            $contactPhone = new Entity\ContactDetails(
                contact: $contact,
                type: ContactDetailsType::PHONE,
                value: $this->libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::E164)
            );
            $contactPhone->setLabel(empty(!$item['label']) ? $item['label'] : null);

            $this->getEntityManager()->persist($contactPhone);
        }

        // Tags
        $tags = $input->getParameter('tags', []);
        foreach ($tags as $item) {
            if (!isset($item['id']) || $item['id'] <= 0) {
                // Проверка на уникальность. UNIQ в entity не добавить т.к. в разных
                // организациях могут быть одинаковые имена.
                // TODO: REVISION Можно добавить группу уникальных полей!
                if ($contactTagRepository->findOneBy(['name' => $item['name']])) {
                    throw new UnprocessableEntity("Tag \"{$item['name']}\" not unique", 'tag_not_unique');
                }

                // Создания новых тегов
                $tags = new Entity\ContactTag(
                    name: $item['name'],
                    color: $item['color'],
                    organization: $this->getUser()->getOrganization()
                );
                $tags->setName($item['name']);
                $tags->setColor($item['color']);
                $this->getEntityManager()->persist($tags);
                $contact->addTags($tags);
            } else {
                // Привязка существующих тегов
                $tags = $contactTagRepository->find($item['id']);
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

        $this->messageBus->dispatch(new SetTimeZoneContact());

        $output->write([
            'id' => $contact->getId(),
        ]);
    }

    private function ValidatePhoneNumber(string $text, string $defaultRegion = 'RU'): bool
    {
        $util = PhoneNumberUtil::getInstance();
        try {
            return $util->isValidNumber($util->parse($text, $defaultRegion));
        } catch (Exception $exception) {
            return false;
        }
    }
}
